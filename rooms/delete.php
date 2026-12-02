<?php
require_once '../config/database.php';
session_start();

// Security: Only Admins should delete
if (!isset($_SESSION['role']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'owner')) {
    header("Location: index.php?error=unauthorized");
    exit;
}

if (isset($_GET['id'])) {
    $id = $_GET['id'];

    // 1. Check if the room is currently occupied
    $stmt = $pdo->prepare("SELECT status FROM rooms WHERE id = ?");
    $stmt->execute([$id]);
    $room = $stmt->fetch();

    if ($room && $room['status'] === 'occupied') {
        // Prevent deletion of occupied rooms
        header("Location: index.php?error=occupied");
        exit;
    }

    // 2. If safe, delete the room
    $delete = $pdo->prepare("DELETE FROM rooms WHERE id = ?");
    if ($delete->execute([$id])) {
        header("Location: index.php?success=deleted");
    }
}
?>