<?php

require_once '../config/database.php';
session_start();

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

// NEW: Define management access for this page
$canManage = (isset($_SESSION['role']) && ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'owner'));

// Fetch all rooms from database
try {
    $stmt = $pdo->query("SELECT * FROM rooms ORDER BY room_number ASC");
    $rooms = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

include '../includes/header.php';
?>

<?php if (isset($_GET['success']) && $_GET['success'] == 'deleted'): ?>
    <div class="alert alert-success border-0 shadow-sm mb-4">Room successfully removed from inventory.</div>
<?php endif; ?>

<?php if (isset($_GET['error']) && $_GET['error'] == 'occupied'): ?>
    <div class="alert alert-danger border-0 shadow-sm mb-4">Cannot delete! This room is currently occupied by a guest.</div>
<?php endif; ?>

<style>
    body { background-color: #f8f9fa; }
    
    .room-card { 
        border: none; 
        border-radius: 20px; 
        overflow: hidden; 
        background: #fff; 
        transition: transform 0.3s ease;
    }
    
    .room-card:hover { 
        transform: translateY(-8px); 
        box-shadow: 0 15px 30px rgba(0,0,0,0.1) !important; 
    }

    .room-img-container { 
        height: 230px; 
        position: relative; 
        background: #e9ecef; 
    }

    .room-img-container img { 
        width: 100%; 
        height: 100%; 
        object-fit: cover; 
    }

    .status-badge { 
        position: absolute; 
        top: 15px; 
        right: 15px; 
        padding: 6px 14px; 
        border-radius: 50px; 
        font-size: 11px; 
        font-weight: bold; 
        text-transform: uppercase; 
        letter-spacing: 0.5px;
        color: white;
        box-shadow: 0 4px 10px rgba(0,0,0,0.2);
    }

    .price-tag { 
        color: #d4af37; 
        font-weight: bold; 
        font-size: 1.2rem; 
    }

    .room-type-label {
        font-size: 0.85rem;
        color: #6c757d;
        text-transform: uppercase;
        letter-spacing: 1px;
    }
</style>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-end mb-5">
        <div>
            <h6 class="text-uppercase fw-bold mb-1" style="color: #d4af37; letter-spacing: 2px;">Accommodation</h6>
            <h1 class="fw-bold" style="font-family: 'Times New Roman', serif; font-size: 2.5rem;">Room Inventory</h1>
        </div>
        
        <?php if ($canManage): ?>
            <a href="create.php" class="btn btn-dark px-4 py-2 rounded-pill shadow-sm">
                <i class="bi bi-plus-lg me-2"></i>Add New Room
            </a>
        <?php endif; ?>
    </div>

    <div class="row g-4">
        <?php if (count($rooms) > 0): ?>
            <?php foreach ($rooms as $room): ?>
                <?php 
                    $type = isset($room['type']) ? strtolower($room['type']) : 'standard';
                    $status = isset($room['status']) ? strtolower($room['status']) : 'available';
                    $roomNo = isset($room['room_number']) ? $room['room_number'] : 'N/A';
                    $price = isset($room['price']) ? $room['price'] : 0;
                    
                    $imgFile = 'standard.png';
                    if (strpos($type, 'deluxe') !== false) $imgFile = 'deluxe.png';
                    elseif (strpos($type, 'suite') !== false) $imgFile = 'suite.png';
                    elseif (strpos($type, 'joint') !== false) $imgFile = 'joint.png';
                    elseif (strpos($type, 'connecting') !== false) $imgFile = 'connecting.png';
                ?>
                
                <div class="col-lg-4 col-md-6">
                    <div class="card room-card shadow-sm h-100">
                        <div class="room-img-container">
                            <img src="../assets/images/<?= $imgFile ?>" alt="<?= ucfirst($type) ?>">
                            
                            <?php 
                                $badgeColor = 'bg-success'; 
                                if($status == 'occupied') $badgeColor = 'bg-danger';
                                if($status == 'maintenance') $badgeColor = 'bg-warning text-dark';
                            ?>
                            <span class="status-badge <?= $badgeColor ?>">
                                <?= $status ?>
                            </span>
                        </div>

                        <div class="card-body p-4">
                            <div class="room-type-label mb-1"><?= ucfirst($type) ?> Room</div>
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h4 class="fw-bold mb-0">Room <?= htmlspecialchars($roomNo) ?></h4>
                                <span class="price-tag">₱<?= number_format($price, 2) ?></span>
                            </div>
                            
                            <hr class="my-3" style="opacity: 0.1;">
                            
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="btn-group">
                                    <?php if ($canManage): ?>
                                        <a href="edit.php?id=<?= $room['id'] ?>" class="btn btn-sm btn-outline-dark px-3">Edit</a>
                                        <a href="delete.php?id=<?= $room['id'] ?>" 
                                           class="btn btn-sm btn-outline-danger px-3" 
                                           onclick="return confirm('Are you sure you want to remove Room <?= $room['room_number'] ?>?')">Delete</a>
                                    <?php endif; ?>
                                </div>
                                
                                <?php if ($status == 'available'): ?>
                                    <a href="../bookings/create.php?room_id=<?= $room['id'] ?>" class="btn btn-sm btn-dark px-3 fw-bold">Book Now</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12 text-center py-5">
                <p class="text-muted">No rooms registered in the system yet.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>