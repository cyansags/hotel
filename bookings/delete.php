<?php
require_once '../config/database.php';
session_start();

// SECURITY CHECK: Allow both Admin and Owner to manage bookings
if (!isset($_SESSION['role']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'owner')) {
    header("Location: ../index.php");
    exit;
}

if (isset($_GET['id'])) {
    $id = $_GET['id'];

    try {
        $pdo->beginTransaction();

        // 1. Find out which room this booking was using
        $stmt = $pdo->prepare("SELECT room_id FROM bookings WHERE id = ?");
        $stmt->execute([$id]);
        $booking = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($booking) {
            // 2. Set that room back to 'available'
            $updateRoom = $pdo->prepare("UPDATE rooms SET status = 'available' WHERE id = ?");
            $updateRoom->execute([$booking['room_id']]);

            // 3. Delete the booking record
            $deleteBooking = $pdo->prepare("DELETE FROM bookings WHERE id = ?");
            $deleteBooking->execute([$id]);
        }

        $pdo->commit();
        header("Location: index.php?msg=deleted");
    } catch (Exception $e) {
        $pdo->rollBack();
        die("Error deleting booking: " . $e->getMessage());
    }
} else {
    header("Location: index.php");
}
exit;