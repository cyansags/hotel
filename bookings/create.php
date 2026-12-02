<?php
require_once '../config/database.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

// Fetch Guests and Available Rooms for the dropdowns
$guests = $pdo->query("SELECT id, name FROM guests ORDER BY name ASC")->fetchAll();
$rooms = $pdo->query("SELECT id, room_number, type, price FROM rooms WHERE status = 'available' ORDER BY room_number ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $stmt = $pdo->prepare("INSERT INTO bookings (guest_id, room_id, check_in, check_out, total_price, status) VALUES (?, ?, ?, ?, ?, 'Confirmed')");
        
        // Calculate price on server-side for security
        $roomStmt = $pdo->prepare("SELECT price FROM rooms WHERE id = ?");
        $roomStmt->execute([$_POST['room_id']]);
        $room = $roomStmt->fetch();
        
        $days = (strtotime($_POST['check_out']) - strtotime($_POST['check_in'])) / 86400;
        $total = $room['price'] * $days;

        if ($stmt->execute([$_POST['guest_id'], $_POST['room_id'], $_POST['check_in'], $_POST['check_out'], $total])) {
            // Update room status to occupied
            $pdo->prepare("UPDATE rooms SET status = 'occupied' WHERE id = ?")->execute([$_POST['room_id']]);
            header("Location: index.php?success=booked");
            exit;
        }
    } catch (PDOException $e) {
        $error = "Booking Error: " . $e->getMessage();
    }
}

include '../includes/header.php';
?>

<style>
    .booking-card {
        background: white;
        border-radius: 35px;
        box-shadow: 0 30px 60px rgba(0,0,0,0.1);
        border: 1px solid rgba(212, 175, 55, 0.1);
        overflow: hidden;
    }
    .luxury-label {
        font-size: 0.75rem;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 2px;
        color: #d4af37;
        margin-bottom: 10px;
        display: block;
    }
    .booking-input {
        border: none;
        border-bottom: 2px solid #f0f0f0;
        border-radius: 0;
        padding: 12px 0;
        background: transparent;
        transition: 0.3s;
    }
    .booking-input:focus {
        box-shadow: none;
        border-bottom: 2px solid #1a1a1a;
    }
    .price-display {
        background: #fdfdfb;
        border-radius: 20px;
        padding: 30px;
        border: 1px dashed #d4af37;
    }
</style>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="booking-card">
                <div class="row g-0">
                    <div class="col-md-4 bg-dark p-5 text-white d-flex flex-column justify-content-center">
                        <h6 class="text-gold mb-3" style="letter-spacing: 3px;">RESERVATION</h6>
                        <h2 class="display-6" style="font-family: 'Times New Roman', serif;">Secure the Apex Experience.</h2>
                        <p class="opacity-50 mt-3">Ensure all guest details match legal identification upon check-in.</p>
                    </div>

                    <div class="col-md-8 p-5">
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger border-0 small mb-4"><?= $error ?></div>
                        <?php endif; ?>

                        <form method="POST" id="bookingForm">
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <label class="luxury-label">Select Guest</label>
                                    <select name="guest_id" class="form-select booking-input" required>
                                        <option value="">Choose a VIP...</option>
                                        <?php foreach ($guests as $g): ?>
                                            <option value="<?= $g['id'] ?>"><?= htmlspecialchars($g['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="luxury-label">Select Room</label>
                                    <select name="room_id" id="room_id" class="form-select booking-input" required onchange="calculateTotal()">
                                        <option value="">Choose a Suite...</option>
                                        <?php foreach ($rooms as $r): ?>
                                            <option value="<?= $r['id'] ?>" data-price="<?= $r['price'] ?>">
                                                Room <?= $r['room_number'] ?> - <?= $r['type'] ?> (₱<?= number_format($r['price'], 0) ?>/night)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="row mb-5">
                                <div class="col-md-6">
                                    <label class="luxury-label">Check-In Date</label>
                                    <input type="date" name="check_in" id="check_in" class="form-control booking-input" required onchange="calculateTotal()">
                                </div>
                                <div class="col-md-6">
                                    <label class="luxury-label">Check-Out Date</label>
                                    <input type="date" name="check_out" id="check_out" class="form-control booking-input" required onchange="calculateTotal()">
                                </div>
                            </div>

                            <div class="price-display mb-4 d-flex justify-content-between align-items-center">
                                <div>
                                    <h5 class="mb-0 fw-bold">Estimated Total</h5>
                                    <small class="text-muted">Final price calculated upon confirmation</small>
                                </div>
                                <h2 class="text-dark fw-bold mb-0" id="totalPriceDisplay">₱0.00</h2>
                            </div>

                            <div class="d-flex justify-content-between align-items-center">
                                <a href="index.php" class="text-muted small fw-bold text-decoration-none">CANCEL</a>
                                <button type="submit" class="btn btn-dark px-5 py-3 rounded-pill fw-bold shadow">
                                    CONFIRM RESERVATION
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function calculateTotal() {
    const roomSelect = document.getElementById('room_id');
    const checkIn = document.getElementById('check_in').value;
    const checkOut = document.getElementById('check_out').value;
    const display = document.getElementById('totalPriceDisplay');

    if (roomSelect.value && checkIn && checkOut) {
        const pricePerNight = roomSelect.options[roomSelect.selectedIndex].getAttribute('data-price');
        const date1 = new Date(checkIn);
        const date2 = new Date(checkOut);
        
        const diffTime = Math.abs(date2 - date1);
        const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)); 
        
        if (date2 > date1) {
            const total = diffDays * pricePerNight;
            display.innerText = '₱' + total.toLocaleString(undefined, {minimumFractionDigits: 2});
        } else {
            display.innerText = '₱0.00';
        }
    }
}
</script>

<?php include '../includes/footer.php'; ?>