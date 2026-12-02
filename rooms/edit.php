<?php
require_once '../config/database.php';
session_start();

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'owner')) {
    header("Location: index.php");
    exit;
}

// Fetch current room data
if (isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM rooms WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $room = $stmt->fetch();
}

if (!$room) {
    header("Location: index.php");
    exit;
}

// Handle Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare("UPDATE rooms SET room_number = ?, type = ?, price = ?, status = ? WHERE id = ?");
    if ($stmt->execute([$_POST['room_number'], $_POST['type'], $_POST['price'], $_POST['status'], $_GET['id']])) {
        header("Location: index.php?success=updated");
        exit;
    }
}

include '../includes/header.php';
?>

<style>
    body { background: #fdfdfb; }
    
    .edit-wrapper {
        max-width: 1100px;
        margin: 40px auto;
        background: #fff;
        border-radius: 40px;
        overflow: hidden;
        box-shadow: 0 40px 80px rgba(0,0,0,0.12);
        display: flex;
        min-height: 650px;
    }

    /* Left Aesthetic Sidebar with Dynamic Image */
    .edit-sidebar {
        width: 45%;
        background: #1a1a1a;
        color: white;
        display: flex;
        flex-direction: column;
        justify-content: flex-end;
        position: relative;
        overflow: hidden;
    }

    #sidePreviewImg {
        position: absolute;
        top: 0; left: 0;
        width: 100%; height: 100%;
        object-fit: cover;
        opacity: 0.4; /* Darkened to make text pop */
        transition: 0.6s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .sidebar-overlay {
        position: relative;
        z-index: 2;
        padding: 60px;
        background: linear-gradient(to top, rgba(0,0,0,0.9), transparent);
    }

    .room-circle {
        width: 100px; height: 100px;
        border: 2px solid #d4af37;
        border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-size: 2rem; font-family: 'Times New Roman', serif;
        margin-bottom: 20px; color: #d4af37;
        background: rgba(0,0,0,0.3);
    }

    /* Right Form Content */
    .edit-form-area { width: 55%; padding: 60px; background: white; }

    .luxury-input {
        border: none; border-bottom: 2px solid #f0f0f0;
        border-radius: 0; padding: 15px 0;
        font-size: 1.1rem; transition: 0.4s;
    }

    .luxury-input:focus { box-shadow: none; border-bottom: 2px solid #d4af37; }

    /* Custom Status Pills */
    .status-pill {
        padding: 10px 20px; border-radius: 50px;
        border: 2px solid #eee; cursor: pointer;
        transition: 0.3s; display: inline-block;
        margin-right: 8px; font-size: 0.85rem; font-weight: bold;
    }

    .status-check:checked + .status-pill.available { background: #e8f5e9; border-color: #4caf50; color: #2e7d32; }
    .status-check:checked + .status-pill.occupied { background: #ffebee; border-color: #f44336; color: #c62828; }
    .status-check:checked + .status-pill.maintenance { background: #fff8e1; border-color: #ffc107; color: #8d6e63; }

    .btn-save {
        background: #1a1a1a; color: white;
        padding: 15px 45px; border-radius: 50px;
        border: none; letter-spacing: 2px;
        text-transform: uppercase; font-weight: bold;
        transition: 0.3s;
    }

    .btn-save:hover { background: #d4af37; transform: translateY(-3px); box-shadow: 0 10px 20px rgba(212, 175, 55, 0.3); }
    .text-gold { color: #d4af37 !important; }
</style>

<div class="container">
    <div class="edit-wrapper">
        <div class="edit-sidebar">
            <img id="sidePreviewImg" src="../assets/images/<?= strtolower($room['type']) ?>.png" alt="Preview">
            
            <div class="sidebar-overlay">
                <div class="room-circle" id="circleNumber"><?= $room['room_number'] ?></div>
                <h6 class="text-gold text-uppercase mb-1" style="letter-spacing: 3px;">Room Profile</h6>
                <h2 id="sideTypeName" style="font-family: 'Times New Roman', serif; font-size: 2.8rem;"><?= $room['type'] ?></h2>
                <p class="opacity-75">Modify pricing, status, and category for this sanctuary.</p>
            </div>
        </div>

        <div class="edit-form-area">
            <h2 class="fw-bold mb-5">Edit Details</h2>
            
            <form method="POST">
                <div class="row g-4">
                    <div class="col-md-6">
                        <label class="small fw-bold text-muted text-uppercase">Room Number</label>
                        <input type="text" name="room_number" id="roomNumInput" class="form-control luxury-input" value="<?= $room['room_number'] ?>" onkeyup="updateCircle()" required>
                    </div>
                    
                    <div class="col-md-6">
                        <label class="small fw-bold text-muted text-uppercase">Category</label>
                        <select name="type" id="typeSelect" class="form-select luxury-input" onchange="updateSidebar()" required>
                            <option value="Standard" <?= $room['type'] == 'Standard' ? 'selected' : '' ?>>Standard</option>
                            <option value="Deluxe" <?= $room['type'] == 'Deluxe' ? 'selected' : '' ?>>Deluxe</option>
                            <option value="Suite" <?= $room['type'] == 'Suite' ? 'selected' : '' ?>>Suite</option>
                            <option value="Joint" <?= $room['type'] == 'Joint' ? 'selected' : '' ?>>Joint</option>
                            <option value="Connecting" <?= $room['type'] == 'Connecting' ? 'selected' : '' ?>>Connecting</option>
                        </select>
                    </div>

                    <div class="col-12 mt-4">
                        <label class="small fw-bold text-muted text-uppercase d-block mb-3">Occupancy Status</label>
                        
                        <input type="radio" name="status" value="available" id="s1" class="status-check d-none" <?= $room['status'] == 'available' ? 'checked' : '' ?>>
                        <label for="s1" class="status-pill available">Available</label>

                        <input type="radio" name="status" value="occupied" id="s2" class="status-check d-none" <?= $room['status'] == 'occupied' ? 'checked' : '' ?>>
                        <label for="s2" class="status-pill occupied">Occupied</label>

                        <input type="radio" name="status" value="maintenance" id="s3" class="status-check d-none" <?= $room['status'] == 'maintenance' ? 'checked' : '' ?>>
                        <label for="s3" class="status-pill maintenance">Maintenance</label>
                    </div>

                    <div class="col-12 mt-4">
                        <label class="small fw-bold text-muted text-uppercase">Daily Rate (₱)</label>
                        <input type="number" name="price" id="priceInput" class="form-control luxury-input fw-bold text-success" value="<?= $room['price'] ?>" required>
                    </div>
                </div>

                <div class="mt-5 pt-4 d-flex align-items-center justify-content-between">
                    <a href="index.php" class="text-decoration-none text-muted fw-bold small">BACK TO LIST</a>
                    <button type="submit" class="btn-save">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Pricing and Image Map
const roomConfigs = {
    'Standard': { price: 2500, img: 'standard.png' },
    'Deluxe': { price: 4500, img: 'deluxe.png' },
    'Suite': { price: 8500, img: 'suite.png' },
    'Joint': { price: 6000, img: 'joint.png' },
    'Connecting': { price: 5500, img: 'connecting.png' }
};

function updateSidebar() {
    const type = document.getElementById('typeSelect').value;
    const data = roomConfigs[type];

    // Update the Sidebar Image with a smooth fade
    const img = document.getElementById('sidePreviewImg');
    img.style.opacity = 0;
    
    setTimeout(() => {
        img.src = `../assets/images/${data.img}`;
        img.style.opacity = 0.4;
    }, 200);

    // Update Text and Price
    document.getElementById('sideTypeName').innerText = type;
    document.getElementById('priceInput').value = data.price;
}

function updateCircle() {
    const num = document.getElementById('roomNumInput').value;
    document.getElementById('circleNumber').innerText = num || "?";
}
</script>

<?php include '../includes/footer.php'; ?>