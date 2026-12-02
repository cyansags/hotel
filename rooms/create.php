<?php
require_once '../config/database.php';
session_start();

// Security check
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'owner')) {
    header("Location: index.php");
    exit;
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare("INSERT INTO rooms (room_number, type, price, status) VALUES (?, ?, ?, 'available')");
    if ($stmt->execute([$_POST['room_number'], $_POST['type'], $_POST['price']])) {
        header("Location: index.php?success=added");
        exit;
    }
}

include '../includes/header.php';
?>

<style>
    body { background: #f4f4f2; }
    
    .create-container {
        max-width: 1000px;
        margin: 50px auto;
        border-radius: 30px;
        overflow: hidden;
        background: #fff;
        box-shadow: 0 25px 50px rgba(0,0,0,0.15);
        border: 1px solid rgba(212, 175, 55, 0.2);
    }

    /* Left Side Preview */
    .preview-panel {
        background: #222;
        color: white;
        position: relative;
        min-height: 400px;
    }

    #roomPrevImg {
        width: 100%;
        height: 100%;
        object-fit: cover;
        opacity: 0.7;
        transition: 0.5s ease;
    }

    .preview-content {
        position: absolute;
        bottom: 0;
        left: 0;
        width: 100%;
        padding: 40px;
        background: linear-gradient(transparent, rgba(0,0,0,0.9));
    }

    .text-gold { color: #d4af37 !important; }

    /* Right Side Form */
    .form-panel { padding: 50px; }

    .luxury-input {
        border: none;
        border-bottom: 2px solid #eee;
        border-radius: 0;
        padding: 12px 0;
        font-size: 1.1rem;
        transition: 0.3s;
    }

    .luxury-input:focus {
        box-shadow: none;
        border-bottom: 2px solid #d4af37;
        background: transparent;
    }

    .amenity-tag {
        display: inline-block;
        padding: 5px 12px;
        background: rgba(212, 175, 55, 0.1);
        color: #b08d1a;
        border-radius: 50px;
        font-size: 12px;
        margin-right: 5px;
        margin-bottom: 5px;
        font-weight: bold;
    }
</style>

<div class="container">
    <div class="create-container">
        <div class="row g-0">
            <div class="col-md-5 preview-panel d-none d-md-block">
                <img id="roomPrevImg" src="../assets/images/standard.png" alt="Preview">
                <div class="preview-content">
                    <h6 class="text-gold text-uppercase mb-2" style="letter-spacing: 3px;">Previewing</h6>
                    <h2 id="prevTypeName" style="font-family: 'Times New Roman', serif; font-size: 2.5rem;">Standard</h2>
                    <p id="prevPriceTag" class="fs-4 fw-light">₱2,500.00 <small>/ night</small></p>
                    <div id="amenitiesList">
                        <span class="amenity-tag">Free Wi-Fi</span>
                        <span class="amenity-tag">TV</span>
                    </div>
                </div>
            </div>

            <div class="col-md-7 form-panel">
                <div class="mb-5">
                    <h2 class="fw-bold text-dark">New Sanctuary</h2>
                    <p class="text-muted">Register a new room into the Seven Apex collection.</p>
                </div>

                <form method="POST">
                    <div class="mb-4">
                        <label class="small fw-bold text-uppercase text-muted">Room Number</label>
                        <input type="text" name="room_number" class="form-control luxury-input" placeholder="e.g. 402" required>
                    </div>

                    <div class="mb-4">
                        <label class="small fw-bold text-uppercase text-muted">Category Selection</label>
                        <select name="type" id="typeSelect" class="form-select luxury-input" onchange="syncRoomDetails()" required>
                            <option value="Standard">Standard</option>
                            <option value="Deluxe">Deluxe</option>
                            <option value="Suite">Suite</option>
                            <option value="Joint">Joint</option>
                            <option value="Connecting">Connecting</option>
                        </select>
                    </div>

                    <div class="mb-5">
                        <label class="small fw-bold text-uppercase text-muted">Fixed Daily Rate (₱)</label>
                        <input type="number" name="price" id="priceInput" class="form-control luxury-input text-success fw-bold" value="2500" readonly>
                    </div>

                    <div class="d-flex align-items-center justify-content-between">
                        <a href="index.php" class="text-muted text-decoration-none small fw-bold">
                            <i class="bi bi-arrow-left me-1"></i> Cancel
                        </a>
                        <button type="submit" class="btn btn-dark px-5 py-3 rounded-pill shadow-lg">
                            Register Room
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Data configuration for the "Extra" feel
const roomConfigs = {
    'Standard': { 
        price: 2500, 
        img: 'standard.png', 
        amenities: ['Free Wi-Fi', 'TV', 'Desk'] 
    },
    'Deluxe': { 
        price: 4500, 
        img: 'deluxe.png', 
        amenities: ['City View', 'Mini Bar', 'King Bed'] 
    },
    'Suite': { 
        price: 8500, 
        img: 'suite.png', 
        amenities: ['Private Balcony', 'Bathtub', 'Living Area', 'Butler Service'] 
    },
    'Joint': { 
        price: 6000, 
        img: 'joint.png', 
        amenities: ['Interconnected', 'Kitchenette', 'Dual TV'] 
    },
    'Connecting': { 
        price: 5500, 
        img: 'connecting.png', 
        amenities: ['Family Access', 'Double Beds', 'Shared Hallway'] 
    }
};

function syncRoomDetails() {
    const type = document.getElementById('typeSelect').value;
    const data = roomConfigs[type];

    // Update UI Elements
    document.getElementById('prevTypeName').innerText = type;
    document.getElementById('priceInput').value = data.price;
    document.getElementById('prevPriceTag').innerHTML = `₱${data.price.toLocaleString()}.00 <small>/ night</small>`;
    document.getElementById('roomPrevImg').src = `../assets/images/${data.img}`;

    // Update Amenities Tags
    const list = document.getElementById('amenitiesList');
    list.innerHTML = '';
    data.amenities.forEach(item => {
        const span = document.createElement('span');
        span.className = 'amenity-tag';
        span.innerText = item;
        list.appendChild(span);
    });
}
</script>

<?php include '../includes/footer.php'; ?>