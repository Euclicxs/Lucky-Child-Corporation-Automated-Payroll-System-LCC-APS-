<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Content-Type: application/json');
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

require_once '../config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid request method']);
    exit;
}

// Face-api descriptor is required; images are not stored/accepted
$capturedDescriptor = $_POST['descriptor'] ?? null;
$faceCount = isset($_POST['face_count']) ? (int)$_POST['face_count'] : 0;
$livenessPassed = isset($_POST['liveness_passed']) && $_POST['liveness_passed'] === '1';

if (!$capturedDescriptor) {
    http_response_code(400);
    echo json_encode(['error' => 'No face descriptor provided']);
    exit;
}

if ($faceCount !== 1) {
    http_response_code(400);
    echo json_encode(['error' => 'Exactly one face must be present']);
    exit;
}

if (!$livenessPassed) {
    http_response_code(400);
    echo json_encode(['error' => 'Liveness check failed']);
    exit;
}

$descriptorArray = json_decode($capturedDescriptor, true);
if (!is_array($descriptorArray) || count($descriptorArray) !== 128) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid descriptor format']);
    exit;
}

// Strict Euclidean distance threshold
$distanceThreshold = 0.55;

// Fetch employees with stored descriptors (JSON arrays)
$stmt = $pdo->query("
    SELECT id, employee_code, first_name, last_name, face_encoding
    FROM employees
    WHERE status = 'Active' AND face_encoding IS NOT NULL AND face_encoding <> ''
");
$employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($employees)) {
    http_response_code(404);
    echo json_encode(['error' => 'No employees with face data found']);
    exit;
}

$bestMatch = null;
$bestDistance = PHP_FLOAT_MAX;

foreach ($employees as $emp) {
    $empDesc = json_decode($emp['face_encoding'], true);
    if (!is_array($empDesc) || count($empDesc) !== 128) {
        continue;
    }

    $distance = calculateEuclideanDistance($descriptorArray, $empDesc);
    if ($distance < $bestDistance) {
        $bestDistance = $distance;
        $bestMatch = $emp;
    }
}

if (!$bestMatch || $bestDistance > $distanceThreshold) {
    echo json_encode([
        'success' => false,
        'message' => 'No matching employee found',
        'bestMatch' => $bestMatch ? [
            'employee_code' => $bestMatch['employee_code'],
            'name' => $bestMatch['first_name'] . ' ' . $bestMatch['last_name'],
            'distance' => round($bestDistance, 4),
            'confidence' => max(0, round((1 - ($bestDistance / $distanceThreshold)) * 100, 2))
        ] : null
    ]);
    exit;
}

echo json_encode([
    'success' => true,
    'employee_id' => $bestMatch['id'],
    'employee_code' => $bestMatch['employee_code'],
    'name' => $bestMatch['first_name'] . ' ' . $bestMatch['last_name'],
    'distance' => round($bestDistance, 4),
    'confidence' => max(0, round((1 - ($bestDistance / $distanceThreshold)) * 100, 2))
]);

exit;

// Calculate Euclidean distance between two descriptors
function calculateEuclideanDistance($desc1, $desc2) {
    if (count($desc1) !== count($desc2)) {
        return PHP_FLOAT_MAX;
    }
    
    $sum = 0;
    for ($i = 0; $i < count($desc1); $i++) {
        $diff = $desc1[$i] - $desc2[$i];
        $sum += $diff * $diff;
    }
    
    return sqrt($sum);
}
?>
