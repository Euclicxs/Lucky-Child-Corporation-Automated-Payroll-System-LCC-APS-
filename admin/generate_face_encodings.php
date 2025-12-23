<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}
require_once '../config/database.php';

$message = '';
$processedCount = 0;
$skippedCount = 0;
$errorCount = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_encodings'])) {
    // Get all employees with photos but no face encoding
    $stmt = $pdo->query("
        SELECT id, employee_code, first_name, last_name, photo_path 
        FROM employees 
        WHERE photo_path IS NOT NULL AND photo_path <> '' 
        AND (face_encoding IS NULL OR face_encoding = '')
        ORDER BY created_at DESC
    ");
    $employees = $stmt->fetchAll();

    if (empty($employees)) {
        $message = '<div class="alert alert-info">No employees with photos but without face encodings found.</div>';
    } else {
        $message = '<div class="alert alert-info">Processing ' . count($employees) . ' employees...</div>';
        $message .= '<div class="card"><div class="card-body"><pre style="max-height: 400px; overflow-y: auto;">';

        foreach ($employees as $emp) {
            $photoPath = '../' . $emp['photo_path'];
            
            if (!file_exists($photoPath)) {
                $message .= "❌ {$emp['employee_code']} - Photo file not found\n";
                $skippedCount++;
                continue;
            }

            // Read image and convert to base64
            $imageData = file_get_contents($photoPath);
            $base64Image = base64_encode($imageData);
            $mimeType = mime_content_type($photoPath);
            $dataUri = "data:{$mimeType};base64,{$base64Image}";

            // For now, just mark as processed
            // In production, you'd use a Node.js service or Python backend to generate encodings
            $message .= "⏳ {$emp['employee_code']} - {$emp['first_name']} {$emp['last_name']} - Ready for encoding\n";
            $processedCount++;
        }

        $message .= '</pre></div></div>';
        $message .= '<div class="alert alert-warning"><strong>Note:</strong> Face encodings require a backend service (Node.js or Python) to generate. This page identifies employees ready for encoding.</div>';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generate Face Encodings - LCC APS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-face-smile me-2"></i>Generate Face Encodings</h2>
            <a href="employees.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-2"></i>Back to Employees
            </a>
        </div>

        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5>Face Encoding Generator</h5>
            </div>
            <div class="card-body">
                <p>This tool identifies employees with photos that need face encodings for face recognition.</p>
                
                <?php if ($message): ?>
                    <?= $message ?>
                <?php endif; ?>

                <form method="POST" class="mt-4">
                    <button type="submit" name="generate_encodings" class="btn btn-primary">
                        <i class="fas fa-cog me-2"></i>Scan for Employees Needing Encodings
                    </button>
                </form>

                <div class="alert alert-info mt-4">
                    <h6><i class="fas fa-info-circle me-2"></i>How to Generate Face Encodings:</h6>
                    <ol class="mb-0">
                        <li>Ensure employees have photos uploaded</li>
                        <li>Click "Scan for Employees Needing Encodings"</li>
                        <li>Use a backend service (Node.js/Python) to generate encodings from photos</li>
                        <li>Store encodings in database</li>
                        <li>Face recognition will then work automatically</li>
                    </ol>
                </div>

                <div class="alert alert-warning mt-3">
                    <h6><i class="fas fa-exclamation-triangle me-2"></i>Backend Service Required:</h6>
                    <p class="mb-0">To generate face encodings, you need to set up a backend service using:</p>
                    <ul class="mb-0 mt-2">
                        <li><strong>Node.js:</strong> Use face-api.js with node-canvas</li>
                        <li><strong>Python:</strong> Use face_recognition or dlib library</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
