<?php
require_once '../config/database.php';
session_start();

// Only allow logged in users (and ideally check for admin role)
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'owner')) {
    header("Location: index.php");
    exit;
}

if (isset($_GET['id'])) {
    $guest_id = $_GET['id'];
    
    try {
        $stmt = $pdo->prepare("DELETE FROM guests WHERE id = ?");
        if ($stmt->execute([$guest_id])) {
            header("Location: index.php?success=deleted");
            exit;
        }
    } catch (PDOException $e) {
        // If there's a foreign key constraint (guest has bookings)
        header("Location: index.php?error=active_bookings");
        exit;
    }
} else {
    header("Location: index.php");
    exit;
}