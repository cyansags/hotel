<?php
require_once 'config/database.php';
session_start();

/**
 * 1. ACCESS CONTROL
 * Ensure only authorized roles can trigger room status changes.
 */
$userRole = strtolower(trim($_SESSION['role'] ?? ''));
// Included common variations for 'Front Desk' and 'Staff'
$allowedRoles = ['admin', 'owner', 'staff', 'front desk', 'receptionist', 'housekeeping'];

if (!in_array($userRole, $allowedRoles)) {
    if (isset($_GET['ajax'])) {
        echo "unauthorized";
        exit;
    }
    header("Location: index.php?error=unauthorized");
    exit;
}

/**
 * 2. PARAMETER VALIDATION
 */
if (isset($_GET['id']) && isset($_GET['status'])) {
    $roomId = (int)$_GET['id'];
    $newStatus = $_GET['status']; // Expected: 'maintenance' or 'available'
    $description = $_GET['desc'] ?? ''; // The "Note" from the modal

    try {
        $pdo->beginTransaction();

        // A. Update the room status in the database
        $stmt = $pdo->prepare("UPDATE rooms SET status = ? WHERE id = ?");
        $stmt->execute([$newStatus, $roomId]);

        // B. Determine the action for the logs
        // If status is 'maintenance' -> Staff "Started" a repair
        // If status is 'available' -> Staff clicked "FIXED" (Completed)
        $logAction = ($newStatus === 'maintenance') ? 'started' : 'completed';

        // C. Insert the entry into maintenance_logs
        $logStmt = $pdo->prepare("INSERT INTO maintenance_logs (room_id, action, issue_description, logged_at) 
                                 VALUES (?, ?, ?, NOW())");
        $logStmt->execute([
            $roomId, 
            $logAction, 
            ($logAction === 'completed' && empty($description)) ? 'Maintenance Cleared' : $description
        ]);

        $pdo->commit();

        // If AJAX request (from JavaScript), return success and stop
        if (isset($_GET['ajax'])) {
            echo "success";
            exit;
        }

    } catch (Exception $e) {
        $pdo->rollBack();
        if (isset($_GET['ajax'])) {
            echo "error: " . $e->getMessage();
            exit;
        }
    }
}

/**
 * 3. FALLBACK REDIRECT
 * If for some reason the JS fails or it's a direct link, go back to the maintenance section
 */
header("Location: index.php?success=status_updated#maintenance-section");
exit;