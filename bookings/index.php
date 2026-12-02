<?php
require_once '../config/database.php';
session_start();

// Security Check
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

// --- PHP DELETE LOGIC ---
if (isset($_POST['delete_booking'])) {
    $booking_id = $_POST['booking_id'];
    $room_id = $_POST['room_id'];

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("DELETE FROM bookings WHERE id = ?");
        $stmt->execute([$booking_id]);
        $stmt = $pdo->prepare("UPDATE rooms SET status = 'available' WHERE id = ?");
        $stmt->execute([$room_id]);
        $pdo->commit();
        header("Location: index.php?msg=removed");
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        die("Error: " . $e->getMessage());
    }
}

// Fetch bookings
$query = "SELECT b.*, g.name as guest_name, r.room_number, r.type as room_type, r.id as room_id 
          FROM bookings b 
          JOIN guests g ON b.guest_id = g.id 
          JOIN rooms r ON b.room_id = r.id 
          ORDER BY b.check_in DESC";
$stmt = $pdo->query($query);
$bookings = $stmt->fetchAll();

include '../includes/header.php';
?>

<style>
    body { background: #fdfdfb; }
    .booking-table {
        background: white;
        border-radius: 30px;
        overflow: hidden;
        box-shadow: 0 20px 40px rgba(0,0,0,0.05);
    }
    .booking-table thead { background: #1a1a1a; color: #d4af37; }
    .booking-table th { padding: 20px; text-transform: uppercase; font-size: 0.75rem; letter-spacing: 1px; }
    .booking-table td { padding: 20px; vertical-align: middle; border-bottom: 1px solid #f8f9fa; }
    
    .status-pill {
        padding: 6px 15px; border-radius: 50px; font-size: 0.7rem; font-weight: bold; text-transform: uppercase;
        display: inline-block;
    }
    /* Fixed logic: ensure these match the strtolower(str_replace(' ', '-', $status)) result */
    .status-confirmed { background: #e3f2fd; color: #1976d2; }
    .status-checked-in { background: #e8f5e9; color: #2e7d32; }
    .status-checked-out { background: #f5f5f5; color: #757575; }
    .status-cancelled { background: #ffebee; color: #c62828; }
    
    .room-badge {
        background: #1a1a1a; color: #d4af37; padding: 5px 12px; border-radius: 8px; font-weight: bold;
    }
</style>

<form id="delete-form" method="POST" style="display:none;">
    <input type="hidden" name="booking_id" id="delete-booking-id">
    <input type="hidden" name="room_id" id="delete-room-id">
    <input type="hidden" name="delete_booking" value="1">
</form>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-end mb-5">
        <div>
            <h6 style="color: #d4af37; text-transform: uppercase; letter-spacing: 3px; font-size: 0.8rem;">Front Desk</h6>
            <h1 class="fw-bold" style="font-family: 'Times New Roman', serif;">Reservations</h1>
        </div>
        <a href="create.php" class="btn btn-dark px-4 py-2 rounded-pill shadow-sm">
            <i class="bi bi-calendar-plus me-2"></i> New Reservation
        </a>
    </div>

    <div class="booking-table table-responsive">
        <table class="table mb-0">
            <thead>
                <tr>
                    <th>Guest</th>
                    <th>Room</th>
                    <th>Stay Dates</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($bookings as $b): 
                    // Sanitize the status for the CSS class
                    $clean_status = strtolower(str_replace([' ', '_'], '-', $b['status']));
                ?>
                <tr>
                    <td>
                        <div class="fw-bold"><?= htmlspecialchars($b['guest_name']) ?></div>
                        <small class="text-muted">ID: #BK-<?= str_pad($b['id'], 4, '0', STR_PAD_LEFT) ?></small>
                    </td>
                    <td>
                        <span class="room-badge"><?= htmlspecialchars($b['room_number']) ?></span>
                        <div class="small text-muted mt-1"><?= htmlspecialchars($b['room_type']) ?></div>
                    </td>
                    <td>
                        <div class="small fw-bold"><?= date('M d', strtotime($b['check_in'])) ?> - <?= date('M d, Y', strtotime($b['check_out'])) ?></div>
                        <small class="text-muted"><?= round((strtotime($b['check_out']) - strtotime($b['check_in'])) / 86400) ?> Nights</small>
                    </td>
                    <td class="fw-bold text-dark">₱<?= number_format($b['total_price'], 2) ?></td>
                    <td>
                        <span class="status-pill status-<?= $clean_status ?: 'confirmed' ?>">
                            <?= !empty($b['status']) ? htmlspecialchars($b['status']) : 'CONFIRMED' ?>
                        </span>
                    </td>
                    <td>
                        <div class="btn-group">
                            <a href="edit.php?id=<?= $b['id'] ?>" class="btn btn-sm btn-outline-dark border-0" title="Edit Reservation">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <button onclick="deleteBooking(<?= $b['id'] ?>, <?= $b['room_id'] ?>)" class="btn btn-sm btn-outline-danger border-0" title="Delete">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                
                <?php if (empty($bookings)): ?>
                <tr>
                    <td colspan="6" class="text-center py-5 text-muted">No reservations found. Time to check someone in!</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function deleteBooking(bookingId, roomId) {
    Swal.fire({
        title: 'Cancel Reservation?',
        text: "This will remove the booking and set the room to available.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#1a1a1a',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Confirm Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            document.getElementById('delete-booking-id').value = bookingId;
            document.getElementById('delete-room-id').value = roomId;
            document.getElementById('delete-form').submit();
        }
    })
}
</script>

<?php include '../includes/footer.php'; ?>