<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}
require_once '../config/database.php';

// Get all employees
$employees = $pdo->query("SELECT * FROM employees ORDER BY first_name")->fetchAll();

// Handle face encoding upload with validation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_face'])) {
    $empId = $_POST['employee_id'] ?? '';
    $faceData = $_POST['face_data'] ?? '';
    
    if (empty($empId) || empty($faceData)) {
        header('Location: face_recognition.php?error=Missing face data or employee ID');
        exit;
    }
    
    // Validate JSON format
    $decodedData = json_decode($faceData);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($decodedData)) {
        header('Location: face_recognition.php?error=Invalid face data format');
        exit;
    }
    
    // Ensure the array has 128 elements (face descriptor size)
    if (count($decodedData) !== 128) {
        header('Location: face_recognition.php?error=Invalid face descriptor size');
        exit;
    }
    
    $stmt = $pdo->prepare("UPDATE employees SET face_encoding = ? WHERE id = ?");
    if ($stmt->execute([$faceData, $empId])) {
        header('Location: face_recognition.php?success=Face data saved successfully&employee_id=' . $empId);
    } else {
        header('Location: face_recognition.php?error=Failed to save face data&employee_id=' . $empId);
    }
    exit;
}

// Get employee with face data
$selectedEmp = null;
if (isset($_GET['employee_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM employees WHERE id = ?");
    $stmt->execute([$_GET['employee_id']]);
    $selectedEmp = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Face Recognition Setup - LCC APS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.13/dist/face-api.js"></script>
    <style>
        #video, #canvas {
            transform: scaleX(-1); /* Mirror the camera feed */
            max-width: 100%;
            height: auto;
            background: #000;
        }
        
        .main-content {
            padding: 20px;
            margin-left: 250px; /* Adjust based on sidebar width */
        }
        
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
            }
        }
        
        .list-group-item.active {
            background-color: #0d6efd;
            border-color: #0d6efd;
        }
        
        .card {
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .video-container {
            position: relative;
            display: inline-block;
        }
        
        .face-overlay {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 200px;
            height: 250px;
            border: 3px dashed rgba(255,255,255,0.5);
            border-radius: 10px;
            pointer-events: none;
        }
    </style>
</head>
<body>
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h2><i class="fas fa-face-smile me-2"></i>Face Recognition Setup</h2>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i>
                <?= htmlspecialchars($_GET['success']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <?= htmlspecialchars($_GET['error']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- Employee Selection -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-users me-2"></i>Select Employee</h5>
                    </div>
                    <div class="card-body" style="max-height: 600px; overflow-y: auto;">
                        <div class="list-group">
                            <?php foreach ($employees as $emp): ?>
                            <a href="?employee_id=<?= $emp['id'] ?>" class="list-group-item list-group-item-action <?= $selectedEmp && $selectedEmp['id'] == $emp['id'] ? 'active' : '' ?>">
                                <div class="d-flex w-100 justify-content-between">
                                    <strong><?= htmlspecialchars($emp['employee_code']) ?></strong>
                                    <?php if ($emp['face_encoding']): ?>
                                        <span class="badge bg-success"><i class="fas fa-check me-1"></i>Registered</span>
                                    <?php endif; ?>
                                </div>
                                <small class="text-muted"><?= htmlspecialchars($emp['first_name'] . ' ' . $emp['last_name']) ?></small>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Face Capture -->
            <div class="col-md-8">
                <?php if ($selectedEmp): ?>
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="fas fa-user-circle me-2"></i>Capture Face - <?= htmlspecialchars($selectedEmp['first_name'] . ' ' . $selectedEmp['last_name']) ?></h5>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Instructions:</strong>
                            <ul class="mb-0 mt-2">
                                <li>Allow camera access when prompted</li>
                                <li>Position your face clearly in the frame</li>
                                <li>Ensure good lighting conditions</li>
                                <li>Look directly at the camera</li>
                                <li>Click "Capture Face" to register</li>
                            </ul>
                        </div>

                        <div class="text-center mb-4">
                            <div class="video-container">
                                <video id="video" width="400" height="300" autoplay style="display:none;"></video>
                                <div class="face-overlay" id="faceOverlay" style="display:none;"></div>
                            </div>
                            <canvas id="canvas" width="400" height="300" style="display:none;"></canvas>
                            <div id="loading" class="spinner-border text-primary" role="status" style="display:none;">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                        </div>

                        <div class="text-center mb-3">
                            <button class="btn btn-primary" id="startBtn" onclick="startCamera()">
                                <i class="fas fa-camera me-2"></i>Start Camera
                            </button>
                            <button class="btn btn-success" id="captureBtn" onclick="captureFace()" style="display:none;">
                                <i class="fas fa-camera-retro me-2"></i>Capture Face
                            </button>
                            <button class="btn btn-warning" id="retryBtn" onclick="retryCapture()" style="display:none;">
                                <i class="fas fa-redo me-2"></i>Retry Capture
                            </button>
                            <button class="btn btn-secondary" id="stopBtn" onclick="stopCamera()" style="display:none;">
                                <i class="fas fa-stop me-2"></i>Stop Camera
                            </button>
                        </div>

                        <form method="POST" id="faceForm">
                            <input type="hidden" name="employee_id" value="<?= $selectedEmp['id'] ?>">
                            <input type="hidden" name="face_data" id="faceData" value="">
                            
                            <div id="captureStatus" class="alert" style="display:none;">
                                <i class="fas me-2" id="statusIcon"></i>
                                <span id="statusText"></span>
                            </div>

                            <button type="submit" name="save_face" class="btn btn-success w-100" id="saveBtn" style="display:none;">
                                <i class="fas fa-save me-2"></i>Save Face Data
                            </button>
                        </form>

                        <?php if ($selectedEmp['face_encoding']): ?>
                        <div class="alert alert-success mt-3">
                            <i class="fas fa-check-circle me-2"></i>
                            <strong>Face data already registered for this employee.</strong>
                            <p class="mb-0 mt-1">You can update it by capturing a new face image.</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php else: ?>
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="fas fa-user fa-3x text-muted mb-3"></i>
                        <h4 class="text-muted">No Employee Selected</h4>
                        <p class="text-muted">Please select an employee from the list to capture their face</p>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let stream = null;
        let modelsLoaded = false;
        let isCameraActive = false;

        // Load face-api models from CDN
        async function loadFaceApiModels() {
            if (modelsLoaded) {
                console.log('Models already loaded');
                return true;
            }
            
            console.log('Loading face recognition models...');
            showStatus('Loading face recognition models...', 'info', 'fa-spinner fa-spin');
            
            const MODEL_URL = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api/model/';
            
            try {
                await faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL);
                await faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL);
                await faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL);
                
                modelsLoaded = true;
                console.log('Face API models loaded successfully');
                return true;
            } catch (error) {
                console.error('Error loading face-api models:', error);
                showStatus('Failed to load face recognition models. Please refresh the page.', 'danger', 'fa-exclamation-triangle');
                return false;
            }
        }

        function showStatus(message, type = 'info', icon = 'fa-info-circle') {
            const statusDiv = document.getElementById('captureStatus');
            const statusText = document.getElementById('statusText');
            const statusIcon = document.getElementById('statusIcon');
            
            statusDiv.className = `alert alert-${type}`;
            statusText.textContent = message;
            statusIcon.className = `fas ${icon} me-2`;
            statusDiv.style.display = 'block';
        }

        function hideStatus() {
            document.getElementById('captureStatus').style.display = 'none';
        }

        async function startCamera() {
            try {
                document.getElementById('loading').style.display = 'block';
                showStatus('Loading face recognition models...', 'info', 'fa-spinner fa-spin');
                
                // Load models first
                const modelsReady = await loadFaceApiModels();
                if (!modelsReady) {
                    document.getElementById('loading').style.display = 'none';
                    return;
                }

                // Stop any existing stream
                if (stream) {
                    stopCamera();
                }

                // Start camera
                const constraints = { 
                    video: { 
                        width: { ideal: 640 },
                        height: { ideal: 480 },
                        facingMode: 'user',
                        frameRate: { ideal: 30 }
                    } 
                };
                
                stream = await navigator.mediaDevices.getUserMedia(constraints);
                isCameraActive = true;
                
                const video = document.getElementById('video');
                const faceOverlay = document.getElementById('faceOverlay');
                video.srcObject = stream;
                video.style.display = 'block';
                faceOverlay.style.display = 'block';
                
                // Wait for video to be ready
                await new Promise((resolve) => {
                    video.onloadedmetadata = () => {
                        video.play();
                        resolve();
                    };
                });
                
                // Update UI
                document.getElementById('startBtn').style.display = 'none';
                document.getElementById('captureBtn').style.display = 'inline-block';
                document.getElementById('stopBtn').style.display = 'inline-block';
                document.getElementById('loading').style.display = 'none';
                
                showStatus('Camera ready! Position your face in the frame and click "Capture Face".', 'success', 'fa-check-circle');
                
                // Start face detection preview
                detectFacePreview();
                
            } catch (error) {
                console.error('Camera error:', error);
                document.getElementById('loading').style.display = 'none';
                
                let errorMsg = 'Camera Error: ';
                if (error.name === 'NotAllowedError') {
                    errorMsg = 'Camera access denied. Please allow camera access in your browser settings and refresh the page.';
                } else if (error.name === 'NotFoundError') {
                    errorMsg = 'No camera found. Please connect a camera and try again.';
                } else if (error.name === 'NotReadableError') {
                    errorMsg = 'Camera is in use by another application. Please close other camera apps and try again.';
                } else {
                    errorMsg = 'Unable to access camera. Error: ' + error.message;
                }
                
                showStatus(errorMsg, 'danger', 'fa-exclamation-triangle');
            }
        }

        async function detectFacePreview() {
            if (!isCameraActive || !modelsLoaded) return;
            
            const video = document.getElementById('video');
            const canvas = document.createElement('canvas');
            const ctx = canvas.getContext('2d');
            
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            
            try {
                ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
                
                const detections = await faceapi
                    .detectAllFaces(canvas, new faceapi.TinyFaceDetectorOptions({ 
                        inputSize: 320,
                        scoreThreshold: 0.5 
                    }))
                    .withFaceLandmarks();
                
                // Update overlay color based on face detection
                const faceOverlay = document.getElementById('faceOverlay');
                if (detections.length === 1) {
                    faceOverlay.style.borderColor = 'rgba(0, 255, 0, 0.7)';
                    faceOverlay.style.borderStyle = 'solid';
                } else {
                    faceOverlay.style.borderColor = 'rgba(255, 255, 255, 0.5)';
                    faceOverlay.style.borderStyle = 'dashed';
                }
                
                // Continue preview
                if (isCameraActive) {
                    setTimeout(detectFacePreview, 500);
                }
            } catch (error) {
                console.error('Preview error:', error);
            }
        }

        async function captureFace() {
            if (!isCameraActive) {
                showStatus('Please start the camera first.', 'warning', 'fa-exclamation-triangle');
                return;
            }
            
            const video = document.getElementById('video');
            const canvas = document.getElementById('canvas');
            const ctx = canvas.getContext('2d');
            
            try {
                document.getElementById('loading').style.display = 'block';
                showStatus('Detecting face...', 'info', 'fa-spinner fa-spin');
                
                // Stop preview
                isCameraActive = false;
                
                // Draw video frame to canvas
                ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
                
                // Detect face with higher accuracy settings
                const detections = await faceapi
                    .detectAllFaces(canvas, new faceapi.TinyFaceDetectorOptions({ 
                        inputSize: 512,
                        scoreThreshold: 0.7 
                    }))
                    .withFaceLandmarks()
                    .withFaceDescriptors();
                
                document.getElementById('loading').style.display = 'none';
                
                if (detections.length === 0) {
                    showStatus('No face detected! Ensure your face is clearly visible with good lighting.', 'danger', 'fa-exclamation-triangle');
                    document.getElementById('retryBtn').style.display = 'inline-block';
                    isCameraActive = true;
                    detectFacePreview();
                    return;
                }
                
                if (detections.length > 1) {
                    showStatus('Multiple faces detected! Please ensure only one person is in frame.', 'danger', 'fa-exclamation-triangle');
                    document.getElementById('retryBtn').style.display = 'inline-block';
                    isCameraActive = true;
                    detectFacePreview();
                    return;
                }
                
                // Get face descriptor
                const descriptor = detections[0].descriptor;
                const descriptorArray = Array.from(descriptor);
                
                // Validate descriptor
                if (descriptorArray.length !== 128) {
                    showStatus('Invalid face data generated. Please try again.', 'danger', 'fa-exclamation-triangle');
                    document.getElementById('retryBtn').style.display = 'inline-block';
                    isCameraActive = true;
                    detectFacePreview();
                    return;
                }
                
                // Store in hidden field
                document.getElementById('faceData').value = JSON.stringify(descriptorArray);
                
                // Show captured image
                video.style.display = 'none';
                document.getElementById('faceOverlay').style.display = 'none';
                canvas.style.display = 'block';
                
                // Update UI
                document.getElementById('captureBtn').style.display = 'none';
                document.getElementById('retryBtn').style.display = 'inline-block';
                document.getElementById('saveBtn').style.display = 'block';
                
                showStatus('Face captured successfully! Click "Save Face Data" to register.', 'success', 'fa-check-circle');
                
            } catch (error) {
                console.error('Face capture error:', error);
                document.getElementById('loading').style.display = 'none';
                showStatus('Error capturing face: ' + error.message, 'danger', 'fa-exclamation-triangle');
                
                // Restart camera
                isCameraActive = true;
                detectFacePreview();
            }
        }

        function retryCapture() {
            document.getElementById('canvas').style.display = 'none';
            document.getElementById('video').style.display = 'block';
            document.getElementById('faceOverlay').style.display = 'block';
            document.getElementById('captureBtn').style.display = 'inline-block';
            document.getElementById('retryBtn').style.display = 'none';
            document.getElementById('saveBtn').style.display = 'none';
            hideStatus();
            
            if (stream) {
                isCameraActive = true;
                detectFacePreview();
            }
        }

        function stopCamera() {
            if (stream) {
                stream.getTracks().forEach(track => {
                    track.stop();
                });
                stream = null;
            }
            
            isCameraActive = false;
            document.getElementById('video').style.display = 'none';
            document.getElementById('canvas').style.display = 'none';
            document.getElementById('faceOverlay').style.display = 'none';
            document.getElementById('startBtn').style.display = 'inline-block';
            document.getElementById('captureBtn').style.display = 'none';
            document.getElementById('retryBtn').style.display = 'none';
            document.getElementById('stopBtn').style.display = 'none';
            document.getElementById('saveBtn').style.display = 'none';
            hideStatus();
        }

        // Clean up when leaving page
        window.addEventListener('beforeunload', stopCamera);
        
        // Preload models when page loads
        window.addEventListener('load', async () => {
            console.log('Page loaded, preloading models...');
            await loadFaceApiModels().catch(console.error);
        });
        
        // Handle form submission
        document.getElementById('faceForm').addEventListener('submit', function(e) {
            const faceData = document.getElementById('faceData').value;
            if (!faceData) {
                e.preventDefault();
                showStatus('No face data to save. Please capture a face first.', 'warning', 'fa-exclamation-triangle');
                return false;
            }
            
            showStatus('Saving face data...', 'info', 'fa-spinner fa-spin');
            return true;
        });
    </script>
</body>
</html>