<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}
require_once '../config/database.php';

// Handle approval/rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $advanceId = $_POST['advance_id'] ?? 0;
    $action = $_POST['action'] ?? '';
    
    try {
        $pdo->beginTransaction();
        
        // Get advance payment details
        $advStmt = $pdo->prepare("
            SELECT ap.*, e.id as emp_id, e.first_name, e.last_name, e.employee_code, e.hiring_date
            FROM advance_payments ap
            JOIN employees e ON ap.employee_id = e.id
            WHERE ap.id = ?
        ");
        $advStmt->execute([$advanceId]);
        $advance = $advStmt->fetch();
        
        if (!$advance) {
            throw new Exception("Advance payment not found");
        }
        
        // Calculate tenure
        $hireDate = new DateTime($advance['hiring_date']);
        $today = new DateTime();
        $interval = $today->diff($hireDate);
        $monthsEmployed = ($interval->y * 12) + $interval->m;
        $isEligible = $monthsEmployed >= 3;
        
        if ($action === 'approve') {
            // Approve the advance
            $updateStmt = $pdo->prepare("
                UPDATE advance_payments 
                SET status = 'Approved', admin_approval = TRUE, approved_at = NOW()
                WHERE id = ?
            ");
            $updateStmt->execute([$advanceId]);
            
            $notificationMsg = "✓ Your advance payment request of ₱" . number_format($advance['amount'], 2) . " has been APPROVED. It will be deducted from your next Saturday payment.";
            $notificationType = 'advance_payment_approved';
            
        } elseif ($action === 'reject') {
            // Reject the advance
            $rejectReason = $_POST['reject_reason'] ?? 'No reason provided';
            $updateStmt = $pdo->prepare("
                UPDATE advance_payments 
                SET status = 'Rejected', approved_at = NOW(), reject_reason = ?
                WHERE id = ?
            ");
            $updateStmt->execute([$rejectReason, $advanceId]);
            
            $notificationMsg = "✗ Your advance payment request of ₱" . number_format($advance['amount'], 2) . " has been REJECTED. Reason: " . $rejectReason;
            $notificationType = 'advance_payment_rejected';
            
        } elseif ($action === 'emergency_approve') {
            // Emergency approve (for ineligible employees)
            $updateStmt = $pdo->prepare("
                UPDATE advance_payments 
                SET status = 'Approved', admin_approval = TRUE, approved_at = NOW()
                WHERE id = ?
            ");
            $updateStmt->execute([$advanceId]);
            
            // Grant future eligibility
            $eligStmt = $pdo->prepare("UPDATE employees SET advance_payment_allowed = TRUE WHERE id = ?");
            $eligStmt->execute([$advance['emp_id']]);
            
            $notificationMsg = "✓ Your advance payment request of ₱" . number_format($advance['amount'], 2) . " has been APPROVED (Emergency). It will be deducted from your next Saturday payment.";
            $notificationType = 'advance_payment_approved';
        }
        
        // Send notification to employee
        $empNotifStmt = $pdo->prepare("
            INSERT INTO notifications (user_id, type, title, message, reference_id, created_at)
            SELECT id, ?, 'Advance Payment Decision', ?, ?, NOW()
            FROM users WHERE employee_code = ?
        ");
        $empNotifStmt->execute([
            $notificationType,
            $notificationMsg,
            $advanceId,
            $advance['employee_code']
        ]);
        
        $pdo->commit();
        
        header('Location: advance_payments_management.php?success=' . urlencode('Request processed successfully'));
        exit;
        
    } catch (Exception $e) {
        $pdo->rollBack();
        header('Location: advance_payments_management.php?error=' . urlencode($e->getMessage()));
        exit;
    }
}
?>
