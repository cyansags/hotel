<?php
require_once '../config/database.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

// 1. Fetch Booking, Guest, and Room Data
if (isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT b.*, g.name as guest_name, r.room_number, r.price as room_price 
                          FROM bookings b 
                          JOIN guests g ON b.guest_id = g.id 
                          JOIN rooms r ON b.room_id = r.id 
                          WHERE b.id = ?");
    $stmt->execute([$_GET['id']]);
    $booking = $stmt->fetch();
}

if (!$booking) {
    header("Location: index.php");
    exit;
}

// 2. Handle Update Logic
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();

        $new_status = $_POST['status'];
        $room_id = $booking['room_id'];

        // Update the booking details
        $updateStmt = $pdo->prepare("UPDATE bookings SET check_in = ?, check_out = ?, status = ?, total_price = ? WHERE id = ?");
        
        // Recalculate price in case dates changed
        $days = (strtotime($_POST['check_out']) - strtotime($_POST['check_in'])) / 86400;
        $new_total = $booking['room_price'] * $days;

        $updateStmt->execute([$_POST['check_in'], $_POST['check_out'], $new_status, $new_total, $_GET['id']]);

        // AUTOMATION: If guest checks out or cancels, free the room
        if ($new_status === 'Checked Out' || $new_status === 'Cancelled') {
            $pdo->prepare("UPDATE rooms SET status = 'available' WHERE id = ?")->execute([$room_id]);
        } 
        // If they are checked back in or confirmed, set to occupied
        else if ($new_status === 'Checked In' || $new_status === 'Confirmed') {
            $pdo->prepare("UPDATE rooms SET status = 'occupied' WHERE id = ?")->execute([$room_id]);
        }

        $pdo->commit();
        
        // CHANGE: Redirect back to this page so the PRINT button appears immediately
        header("Location: edit.php?id=" . $_GET['id'] . "&success=updated");
        exit;
    } catch (PDOException $e) {
        $pdo->rollBack();
        $error = "Update failed: " . $e->getMessage();
    }
}

include '../includes/header.php';
?>

<style>
    body { background: #fdfdfb; }
    .edit-card {
        background: white; border-radius: 35px; overflow: hidden;
        box-shadow: 0 30px 60px rgba(0,0,0,0.08); border: none;
    }
    .status-panel { background: #1a1a1a; color: #d4af37; padding: 50px; }
    .luxury-input {
        border: none; border-bottom: 2px solid #f0f0f0; border-radius: 0;
        padding: 12px 0; background: transparent; transition: 0.3s;
    }
    .luxury-input:focus { box-shadow: none; border-bottom: 2px solid #d4af37; }
    .gold-label { font-size: 0.7rem; font-weight: bold; text-transform: uppercase; color: #d4af37; letter-spacing: 2px; }
</style>

<div class="container py-5">
    <div class="edit-card">
        <div class="row g-0">
            <div class="col-md-4 status-panel d-flex flex-column justify-content-between">
                <div>
                    <h6 class="text-uppercase mb-4" style="letter-spacing: 3px; opacity: 0.6;">Booking Details</h6>
                    <h2 style="font-family: 'Times New Roman', serif;"><?= htmlspecialchars($booking['guest_name']) ?></h2>
                    <p class="text-white opacity-50">Room <?= htmlspecialchars($booking['room_number']) ?></p>
                </div>
                
                <div class="mt-5">
                    <div class="gold-label mb-2">Current Total</div>
                    <h3 class="fw-bold">₱<?= number_format($booking['total_price'], 2) ?></h3>
                    <small class="opacity-50">#BK-<?= str_pad($booking['id'], 4, '0', STR_PAD_LEFT) ?></small>
                </div>
            </div>

            <div class="col-md-8 p-5">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger small border-0 mb-4"><?= $error ?></div>
                <?php endif; ?>
                
                <?php if (isset($_GET['success'])): ?>
                    <div class="alert alert-success small border-0 mb-4 shadow-sm">Reservation updated successfully.</div>
                <?php endif; ?>

                <form method="POST">
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <label class="gold-label">Check-In Date</label>
                            <input type="date" name="check_in" class="form-control luxury-input" value="<?= $booking['check_in'] ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="gold-label">Check-Out Date</label>
                            <input type="date" name="check_out" class="form-control luxury-input" value="<?= $booking['check_out'] ?>" required>
                        </div>
                    </div>

                    <div class="mb-5">
                        <label class="gold-label">Reservation Status</label>
                        <select name="status" class="form-select luxury-input">
                            <option value="Confirmed" <?= $booking['status'] == 'Confirmed' ? 'selected' : '' ?>>Confirmed</option>
                            <option value="Checked In" <?= $booking['status'] == 'Checked In' ? 'selected' : '' ?>>Checked In</option>
                            <option value="Checked Out" <?= $booking['status'] == 'Checked Out' ? 'selected' : '' ?>>Checked Out (Release Room)</option>
                            <option value="Cancelled" <?= $booking['status'] == 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                        </select>
                    </div>

                    <div class="d-flex justify-content-between align-items-center">
                        <a href="index.php" class="text-muted small fw-bold text-decoration-none">BACK TO DASHBOARD</a>
                        
                        <div class="d-flex gap-2">
                            <?php if (stripos($booking['status'], 'Checked') !== false && stripos($booking['status'], 'In') !== false): ?>
                                <a href="receipt.php?id=<?= $booking['id'] ?>" target="_blank" class="btn btn-outline-dark px-4 py-3 rounded-pill fw-bold">
                                    <i class="bi bi-printer me-2"></i>PRINT SLIP
                                </a>
                            <?php endif; ?>

                            <button type="submit" class="btn btn-dark px-5 py-3 rounded-pill shadow fw-bold">UPDATE RESERVATION</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>