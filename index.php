<?php
require_once 'config/database.php';
session_start();

// --- UPDATED AUTHORIZATION ---
// Grant access to Admin, Owner, AND Staff/Front Desk
$userRole = strtolower(trim($_SESSION['role'] ?? ''));
$isAdminOrOwner = ($userRole === 'admin' || $userRole === 'owner');
$isStaff = ($userRole === 'staff' || $userRole === 'front desk' || $userRole === 'receptionist');
$canAccessMaintenance = ($isAdminOrOwner || $isStaff);

$today = date('Y-m-d');

$logStmt = $pdo->query("SELECT l.*, r.room_number FROM maintenance_logs l 
                        JOIN rooms r ON l.room_id = r.id 
                        ORDER BY l.logged_at DESC LIMIT 5");
$logs = $logStmt->fetchAll();

// --- Updated Counts for the Admin Chart ---
$stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE check_in = ? AND status != 'cancelled'");
$stmt->execute([$today]);
$arrivalsToday = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE check_in = ? AND status = 'Checked-in'");
$stmt->execute([$today]);
$alreadyCheckedIn = $stmt->fetchColumn();

$remainingArrivals = max(0, $arrivalsToday - $alreadyCheckedIn);
$arrivalProgress = ($arrivalsToday > 0) ? round(($alreadyCheckedIn / $arrivalsToday) * 100) : 0;

// Redirect to login if the user is not authenticated
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

include 'includes/header.php';

// Fetch general statistics
try {
    $roomCount = $pdo->query("SELECT COUNT(*) FROM rooms")->fetchColumn();
    $guestCount = $pdo->query("SELECT COUNT(*) FROM guests")->fetchColumn();
    $bookingCount = $pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();

    $revenueQuery = $pdo->query("SELECT SUM(total_price) as total FROM bookings WHERE status != 'Cancelled'")->fetch();
    $totalRevenue = $revenueQuery['total'] ?? 0;

    $occupiedRooms = $pdo->query("SELECT COUNT(*) FROM rooms WHERE status = 'occupied'")->fetchColumn();
    $occupancyRate = ($roomCount > 0) ? round(($occupiedRooms / $roomCount) * 100) : 0;

    $stmt = $pdo->query("SELECT * FROM rooms ORDER BY room_number ASC");
    $allRooms = $stmt->fetchAll();

} catch (PDOException $e) {
    $roomCount = $guestCount = $bookingCount = $totalRevenue = $occupancyRate = 0;
    $allRooms = [];
}
?>

<style>
    /* Keep all your existing CSS */
    .hero-dashboard {
        background: linear-gradient(rgba(0, 0, 0, 0.4), rgba(0, 0, 0, 0.7)), 
                    url('assets/images/dash-bg.png'); 
        background-size: cover;
        background-position: center;
        border-radius: 20px;
        padding: 180px 40px 100px 40px; 
        color: white;
        margin-bottom: 40px;
        box-shadow: 0 15px 35px rgba(0,0,0,0.3);
        border: 1px solid rgba(212, 175, 55, 0.3);
        text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
    }
    .hero-dashboard h1 { font-family: 'Times New Roman', Times, serif; font-size: 4rem; letter-spacing: 8px; margin-bottom: 10px; font-weight: bold; }
    .hero-subtitle { color: #d4af37; text-transform: uppercase; letter-spacing: 6px; font-size: 1.3rem; margin-bottom: 30px; }
    .welcome-text { font-size: 1.1rem; font-weight: 300; margin-bottom: 40px; opacity: 0.9; }
    .stat-card { border: none; border-radius: 15px; background: #fff; transition: all 0.3s ease; border-bottom: 5px solid #d4af37; }
    .stat-card:hover { transform: translateY(-10px); box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important; }
    .btn-luxury { background: transparent; border: 2px solid #d4af37; color: #d4af37; padding: 10px 30px; text-transform: uppercase; letter-spacing: 2px; font-weight: bold; transition: 0.3s; text-decoration: none; }
    .btn-luxury:hover { background: #d4af37; color: #000; }
    .progress-bar-custom { height: 6px; border-radius: 10px; background: #eee; overflow: hidden; margin-top: 10px; }
    .progress-fill { height: 100%; background: #d4af37; transition: 1.5s ease-in-out; }
    .text-gold { color: #d4af37; }
    .room-dot { height: 8px; width: 8px; border-radius: 50%; display: inline-block; margin-right: 5px; }
    .maintenance-btn { font-size: 0.7rem; letter-spacing: 1px; font-weight: bold; }
    .italic { font-style: italic; }

    /* NEW BUTTON COLORS */
    .btn-luxury-white {
        background-color: #d74949!important;
        border: 1px solid #d74949 !important;
        color: #ffffff !important;
    }
    .btn-success {
        background-color: #198754 !important;
        border-color: #198754 !important;
        color: white !important;
    }
    .btn-dark {
        background-color: #212529 !important;
        color: white !important;
    }
</style>

<div class="hero-dashboard text-center">
    <div class="container">
        <h1>SEVEN APEX</h1>
        <div class="hero-subtitle">Grand Hotel Management System</div>
        <p class="welcome-text">
            Welcome, <?= htmlspecialchars($_SESSION['name'] ?? 'Admin') ?> | 
            Status: <span class="text-success fw-bold">Online</span> | 
            Role: <span class="text-gold fw-bold"><?= ucwords($_SESSION['role'] ?? 'Staff') ?></span> |
            <i class="bi bi-clock me-1 ms-2"></i> <span id="liveClock" class="fw-bold"></span>
        </p>
        
        <div class="d-flex justify-content-center gap-3">
            <?php if ($isAdminOrOwner): ?>
                <a href="bookings/index.php" class="btn btn-luxury position-relative">
                    Manage Bookings
                    <?php if ($arrivalsToday > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.7rem; border: 2px solid #000;">
                            <?= $arrivalsToday ?>
                        </span>
                    <?php endif; ?>
                </a>
                <a href="rooms/index.php" class="btn btn-outline-light px-4 border-2 fw-bold">Room Inventory</a>
            <?php else: ?>
                <a href="rooms/index.php" class="btn btn-luxury">Explore Rooms</a>
                <a href="/hotel/bookings/index.php" class="btn btn-outline-light position-relative">
                    <i class="bi bi-journal-bookmark me-1"></i> Bookings
                    <?php if ($arrivalsToday > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.7rem; border: 2px solid #000;">
                            <?= $arrivalsToday ?>
                        </span>
                    <?php endif; ?>
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($isAdminOrOwner): ?>
    <div class="row g-4 mb-5">
        <div class="col-md-3">
            <div class="card stat-card shadow-sm h-100 text-center p-3" style="border-bottom-color: #198754;">
                <div class="card-body">
                    <div class="text-muted text-uppercase small mb-2 fw-bold">Daily Arrivals</div>
                    <h3 class="fw-bold text-dark"><?= $alreadyCheckedIn ?> / <?= $arrivalsToday ?></h3>
                    <div class="progress-bar-custom">
                        <div class="progress-fill" style="width: <?= $arrivalProgress ?>%; background: #198754;"></div>
                    </div>
                    <small class="text-muted mt-2 d-block"><?= $remainingArrivals ?> Remaining Today</small>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card stat-card shadow-sm h-100 text-center p-3">
                <div class="card-body">
                    <div class="text-muted text-uppercase small mb-2 fw-bold">Occupancy Rate</div>
                    <h3 class="fw-bold text-dark mb-1"><?= $occupancyRate ?>%</h3>
                    <div class="progress-bar-custom">
                        <div class="progress-fill" style="width: <?= $occupancyRate ?>%"></div>
                    </div>
                    <small class="text-muted mt-2 d-block"><?= $roomCount ?> Total Rooms</small>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card stat-card shadow-sm h-100 text-center p-3">
                <div class="card-body">
                    <div class="text-muted text-uppercase small mb-2 fw-bold">Total Revenue</div>
                    <h3 class="fw-bold text-dark">₱<?= number_format($totalRevenue, 2) ?></h3>
                    <small class="text-success fw-bold"><i class="bi bi-graph-up"></i> Lifetime</small>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card stat-card shadow-sm h-100 text-center p-3">
                <div class="card-body">
                    <div class="text-muted text-uppercase small mb-2 fw-bold">Elite Guests</div>
                    <h3 class="fw-bold text-dark"><?= $guestCount ?></h3>
                    <a href="guests/index.php" class="text-decoration-none small text-gold">Directory &rarr;</a>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php if ($canAccessMaintenance): ?>
    <div id="maintenance-section" class="mb-5 py-4 px-4 shadow-lg rounded-4 border-0" style="background: white;">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="fw-bold m-0" style="font-family: 'Times New Roman', serif;"><i class="bi bi-tools text-gold me-2"></i> Maintenance Control</h5>
            <div class="small">
                <span class="text-muted me-2"><span class="room-dot bg-success"></span> Available</span>
                <span class="text-muted me-2"><span class="room-dot bg-danger"></span> Maintenance</span>
                <span class="text-muted"><span class="room-dot bg-dark"></span> Occupied</span>
            </div>
        </div>

        <div class="row g-2 mb-4">
            <?php foreach ($allRooms as $room): ?>
                <div class="col-lg-2 col-md-3 col-6">
                    <div class="p-2 border rounded-3 text-center room-card-mini" id="room-card-<?= $room['id'] ?>">
                        <div class="small fw-bold mb-1">Room <?= $room['room_number'] ?></div>
                        
                        <?php 
                            if ($room['status'] === 'maintenance') {
                                // If broken, button is WHITE to set it to AVAILABLE
                                $btnClass = 'btn-luxury-white';
                                $btnText = 'FIX IT';
                            } elseif ($room['status'] === 'occupied') {
                                // If occupied, button is DARK
                                $btnClass = 'btn-dark';
                                $btnText = 'OCCUPIED';
                            } else {
                                // If room is available, button is GREEN to trigger FIX IT (maintenance)
                                $btnClass = 'btn-success';
                                $btnText = 'AVAILABLE';
                            }
                        ?>
                        
                        <button 
                            class="btn btn-sm w-100 maintenance-btn toggle-maintenance <?= $btnClass ?>" 
                            data-id="<?= $room['id'] ?>" 
                            data-status="<?= $room['status'] ?>"
                            <?= ($room['status'] === 'occupied') ? 'disabled' : '' ?>>
                            <?= $btnText ?>
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="mt-4 pt-3 border-top">
            <h6 class="text-muted small text-uppercase fw-bold mb-3" style="letter-spacing: 2px;">Recent Activity Log</h6>
            <div class="table-responsive">
                <table class="table table-sm table-borderless align-middle" style="font-size: 0.85rem;">
                    <tbody id="maintenance-log-body">
                        <?php foreach ($logs as $log): ?>
                        <tr>
                            <td width="50"><i class="bi bi-clock-history text-gold"></i></td>
                            <td>
                                <strong>Room <?= htmlspecialchars($log['room_number']) ?></strong>
                                <?php if(!empty($log['issue_description'])): ?>
                                    <br><small class="text-muted italic">Note: <?= htmlspecialchars($log['issue_description']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($log['action'] === 'started'): ?>
                                    <span class="text-danger"><i class="bi bi-exclamation-triangle-fill me-1"></i> Maintenance Started</span>
                                <?php else: ?>
                                    <span class="text-success"><i class="bi bi-check-circle-fill me-1"></i> Maintenance Completed</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-muted text-end"><?= date('M d, h:i A', strtotime($log['logged_at'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="mb-5">
    <h6 class="text-center text-uppercase fw-bold" style="color: #d4af37; letter-spacing: 5px;">World-Class Amenities</h6>
    <h2 class="text-center mb-5" style="font-family: 'Times New Roman', serif;">Hotel Services</h2>
    <div class="row g-4 text-center">
        <div class="col-md-3 col-6">
            <div class="p-4 shadow-sm h-100" style="background: #fff; border-radius: 15px; border: 1px solid #f1f1f1;">
                <i class="bi bi-cup-hot text-gold mb-3 d-block" style="font-size: 2rem;"></i>
                <h6 class="fw-bold">Dining</h6>
                <small class="text-muted">Michelin Star</small>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="p-4 shadow-sm h-100" style="background: #fff; border-radius: 15px; border: 1px solid #f1f1f1;">
                <i class="bi bi-moisture text-gold mb-3 d-block" style="font-size: 2rem;"></i>
                <h6 class="fw-bold">Infinity Pool</h6>
                <small class="text-muted">Skyline Views</small>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="p-4 shadow-sm h-100" style="background: #fff; border-radius: 15px; border: 1px solid #f1f1f1;">
                <i class="bi bi-gem text-gold mb-3 d-block" style="font-size: 2rem;"></i>
                <h6 class="fw-bold">Luxury Spa</h6>
                <small class="text-muted">Wellness</small>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="p-4 shadow-sm h-100" style="background: #fff; border-radius: 15px; border: 1px solid #f1f1f1;">
                <i class="bi bi-shield-check text-gold mb-3 d-block" style="font-size: 2rem;"></i>
                <h6 class="fw-bold">Concierge</h6>
                <small class="text-muted">24/7 VIP</small>
            </div>
        </div>
    </div>
</div>

<div class="row mt-5 mb-5 align-items-center">
    <div class="col-lg-6">
        <div class="pe-lg-5">
            <h6 class="text-uppercase fw-bold" style="color: #d4af37; letter-spacing: 3px;">The Heritage</h6>
            <h2 class="display-5 fw-bold mb-4" style="font-family: 'Times New Roman', serif;">Defining the Apex of Luxury</h2>
            <p class="lead text-muted">
                Since its inception, Seven Apex Grand Hotel has stood as a beacon of architectural brilliance and Filipino hospitality. 
            </p>
            <p class="text-muted">
                Our philosophy is simple: <strong>Excellence without compromise.</strong> From our curated Michelin-star dining experiences to our world-class spa facilities, every detail is engineered to ensure you are at your "Apex."
            </p>
        </div>
    </div>
    <div class="col-lg-6 mt-4 mt-lg-0">
        <div class="row g-2">
            <div class="col-6"><img src="assets/images/suite.png" class="img-fluid rounded-3 shadow-sm"></div>
            <div class="col-6"><img src="assets/images/example02.png" class="img-fluid rounded-3 shadow-sm"></div>
        </div>
    </div>
</div>

<div class="modal fade" id="maintenanceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
            <div class="modal-header border-0 p-4">
                <h5 class="fw-bold" style="font-family: 'Times New Roman', serif;"><i class="bi bi-pencil-square text-gold me-2"></i>Report Issue</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 pt-0">
                <div class="mb-3">
                    <label class="gold-label mb-2 text-muted text-uppercase small" style="font-size: 0.7rem; letter-spacing: 1px;">Description of the problem</label>
                    <textarea id="issueDesc" class="form-control border-0 bg-light" rows="3" placeholder="e.g. Broken AC, Leaking Faucet..." style="border-radius: 12px;"></textarea>
                </div>
                <button id="confirmMaintenance" class="btn btn-dark w-100 py-3 rounded-pill fw-bold shadow-sm">REPORT & LOCK ROOM</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    let activeRoomId = null;
    const maintenanceModal = new bootstrap.Modal(document.getElementById('maintenanceModal'));

    // --- Maintenance Logic ---
    document.querySelectorAll('.toggle-maintenance').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            activeRoomId = this.getAttribute('data-id');
            const currentStatus = this.getAttribute('data-status');

            if (currentStatus === 'available') {
                document.getElementById('issueDesc').value = ''; 
                maintenanceModal.show();
            } else {
                updateMaintenanceStatus(activeRoomId, 'available', 'Repairs Completed');
            }
        });
    });

    document.getElementById('confirmMaintenance').addEventListener('click', function() {
        const desc = document.getElementById('issueDesc').value;
        updateMaintenanceStatus(activeRoomId, 'maintenance', desc);
        maintenanceModal.hide();
    });

    function updateMaintenanceStatus(id, status, desc) {
        fetch(`update_room_status.php?id=${id}&status=${status}&desc=${encodeURIComponent(desc)}&ajax=1`)
            .then(response => {
                window.location.reload();
            })
            .catch(error => console.error('Error:', error));
    }

    // --- Clock Logic (Improved) ---
    function updateClock() {
        const now = new Date();
        const options = { 
            hour: '2-digit', 
            minute: '2-digit', 
            second: '2-digit', 
            hour12: true 
        };
        const clockEl = document.getElementById('liveClock');
        if(clockEl) {
            clockEl.innerText = now.toLocaleTimeString(undefined, options);
        }
    }

    // Start immediately and set interval
    updateClock();
    setInterval(updateClock, 1000);
});
</script>

<?php include 'includes/footer.php'; ?>