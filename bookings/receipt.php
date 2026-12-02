<?php
require_once '../config/database.php';
session_start();

if (!isset($_GET['id'])) { die("No Booking ID"); }

// Fetch the full details for the receipt
$stmt = $pdo->prepare("SELECT b.*, g.name as guest_name, r.room_number, r.room_type 
                      FROM bookings b 
                      JOIN guests g ON b.guest_id = g.id 
                      JOIN rooms r ON b.room_id = r.id 
                      WHERE b.id = ?");
$stmt->execute([$_GET['id']]);
$booking = $stmt->fetch();

if (!$booking) { die("Booking not found"); }
?>
<!DOCTYPE html>
<html>
<head>
    <title>Receipt - #<?= $booking['id'] ?></title>
    <style>
        body { font-family: 'Courier New', Courier, monospace; width: 300px; margin: 20px auto; padding: 10px; border: 1px solid #eee; }
        .center { text-align: center; }
        .line { border-bottom: 1px dashed #000; margin: 10px 0; }
        .details { font-size: 0.9rem; line-height: 1.6; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body onload="window.print()">
    <div class="center">
        <h3>LUXURY HOTEL</h3>
        <p>CHECK-IN SLIP</p>
    </div>
    <div class="line"></div>
    <div class="details">
        <strong>Guest:</strong> <?= htmlspecialchars($booking['guest_name']) ?><br>
        <strong>Room:</strong> <?= $booking['room_number'] ?> (<?= $booking['room_type'] ?>)<br>
        <strong>Dates:</strong> <?= $booking['check_in'] ?> to <?= $booking['check_out'] ?><br>
        <strong>Total Paid:</strong> ₱<?= number_format($booking['total_price'], 2) ?>
    </div>
    <div class="line"></div>
    <p class="center" style="font-size: 0.7rem;">Thank you for staying with us!</p>
    
    <div class="no-print center">
        <button onclick="window.close()">Close Window</button>
    </div>
</body>
</html>