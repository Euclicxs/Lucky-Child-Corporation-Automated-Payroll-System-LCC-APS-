<?php
session_start();
$sessionError = null;
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['role'] ?? '';
    if ($role === 'admin') {
        header('Location: admin/dashboard.php');
        exit;
    } elseif ($role === 'office_admin') {
        header('Location: admin/dashboard.php');
        exit;
    } elseif ($role === 'employee') {
        header('Location: employee/dashboard.php');
        exit;
    } else {
        // Unknown or missing role: reset session to avoid redirect loop
        session_unset();
        session_destroy();
        $sessionError = 'Your session is invalid. Please log in again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LCC APS - Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <style>
        body { 
           background: linear-gradient(135deg, #ca8a04, #eab308, #facc15); 
            min-height: 100vh; }
        .login-card { 
            background: white; 
            border-radius: 20px; 
            box-shadow: 0 20px 60px rgba(0,0,0,0.3); 
        }
        .login-header { 
            background: while; 
            color: black; 
            border-radius: 20px 20px 0 0; 
        }
        .btn-login { 
            background: linear-gradient(135deg, #ca8a04, #eab308, #facc15); 
            border: none;
            font-weight: 600;
            color: white;
        }
        .btn-login:hover { 
            transform: translateY(-2px); 
            box-shadow: 0 5px 20px rgba(102,126,234,0.4); 
            background: linear-gradient(180deg, #c62828 0%, #e65100 50%, #f9a825 100%);
        }
        .form-control:focus {
            border-color: #d32f2f;
            box-shadow: 0 0 0 0.2rem rgba(211, 47, 47, 0.15);
        }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center">

    <div class="container">

        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="login-card">

                    <div class="login-header text-center py-4">
                        <i class="fas fa-building fa-3x mb-2"></i>
                        <h3>LCC APS</h3>
                        <p class="mb-0">Payroll Management System</p>
                    </div>

                    <div class="card-body p-5">

                        <?php 
                        $errorMessage = $sessionError ?? ($_GET['error'] ?? null);
                        $successMessage = $_GET['logout'] ?? null;
                        
                        if ($successMessage === 'success'): ?>
                            <div class="alert alert-success alert-dismissible fade show">
                                <i class="fas fa-check-circle me-2"></i>
                                <strong>Logged out successfully!</strong> You have been securely logged out.
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php elseif ($errorMessage): ?>
                            <div class="alert alert-danger"><?= htmlspecialchars($errorMessage) ?></div>
                        <?php endif; ?>

                        <form action="auth/login.php" method="POST">
                            <div class="mb-4">
                                <label class="form-label"><i class="fas fa-user me-2"></i>Username</label>
                                <input type="text" name="username" class="form-control form-control-lg" required>
                            </div>
                            <div class="mb-4">
                                <label class="form-label"><i class="fas fa-lock me-2"></i>Password</label>
                                <input type="password" name="password" class="form-control form-control-lg" required>
                            </div>
                            <button type="submit" class="btn btn-login btn-lg w-100 text-white">
                                <i class="fas fa-sign-in-alt me-2"></i>Login
                            </button>
                        </form>

                        <hr class="my-4">

                        <div class="text-center">
                            <p class="text-muted mb-3">Or record attendance</p>
                            <a href="attendance_entry.php" class="btn btn-outline-primary btn-lg w-100">
                                <i class="fas fa-clock me-2"></i>Attendance
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
