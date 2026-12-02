<?php
require_once '../config/database.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

// Search Logic
$search = $_GET['search'] ?? '';
try {
    if ($search) {
        $stmt = $pdo->prepare("SELECT * FROM guests WHERE name LIKE ? OR email LIKE ? ORDER BY id DESC");
        $stmt->execute(["%$search%", "%$search%"]);
    } else {
        $stmt = $pdo->query("SELECT * FROM guests ORDER BY id DESC");
    }
    $guests = $stmt->fetchAll();
} catch (PDOException $e) {
    $guests = [];
}

include '../includes/header.php';
?>

<style>
    body { background: #fdfdfb; }
    .guest-card {
        background: #fff; border: none; border-radius: 25px;
        transition: 0.4s; position: relative; overflow: hidden; min-height: 380px;
        display: flex; flex-direction: column;
    }
    .guest-card:hover { transform: translateY(-10px); box-shadow: 0 20px 40px rgba(0,0,0,0.08) !important; }
    
    .status-ribbon {
        position: absolute; top: 15px; right: -35px; transform: rotate(45deg);
        width: 130px; text-align: center; font-size: 10px; font-weight: bold;
        background: #1a1a1a; color: #d4af37; padding: 4px 0; text-transform: uppercase;
    }

    .avatar-box {
        width: 60px; height: 60px; background: #1a1a1a; color: #d4af37;
        border-radius: 15px; display: flex; align-items: center; justify-content: center;
        font-size: 1.5rem; font-family: 'Times New Roman', serif; margin-bottom: 20px;
    }

    .info-label { font-size: 10px; color: #aaa; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 2px; font-weight: bold; }
    .info-value { font-weight: 600; font-size: 0.9rem; margin-bottom: 15px; color: #333; }
    
    .search-input {
        border-radius: 50px; border: 1px solid #eee; padding: 12px 25px;
        transition: 0.3s; width: 300px;
    }
    .search-input:focus { border-color: #d4af37; box-shadow: 0 0 10px rgba(212,175,55,0.1); outline: none; }
</style>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-end mb-5">
        <div>
            <h6 style="color: #d4af37; text-transform: uppercase; letter-spacing: 3px; font-size: 0.8rem;">Management</h6>
            <h1 class="fw-bold" style="font-family: 'Times New Roman', serif;">Guest Directory</h1>
        </div>
        
        <div class="d-flex gap-3">
            <form method="GET" class="position-relative">
                <input type="text" name="search" class="search-input" placeholder="Search VIPs..." value="<?= htmlspecialchars($search) ?>">
            </form>
            <a href="create.php" class="btn btn-dark px-4 py-2 rounded-pill shadow-sm">
                <i class="bi bi-person-plus me-2"></i> Register Guest
            </a>
        </div>
    </div>

    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success border-0 rounded-pill px-4 mb-4 small shadow-sm">
            Action completed successfully.
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <?php foreach ($guests as $guest): ?>
            <?php 
                $displayName = $guest['name'] ?? 'Elite Guest'; 
                $displayStatus = $guest['status'] ?? 'Regular';
            ?>
            <div class="col-md-4">
                <div class="card guest-card shadow-sm p-4">
                    <div class="status-ribbon"><?= htmlspecialchars($displayStatus) ?></div>
                    <div class="avatar-box"><?= strtoupper(substr($displayName, 0, 1)) ?></div>
                    
                    <h5 class="fw-bold mb-4" style="font-family: 'Times New Roman', serif;"><?= htmlspecialchars($displayName) ?></h5>
                    
                    <div class="info-label">Email Address</div>
                    <div class="info-value text-truncate"><?= htmlspecialchars($guest['email'] ?? 'Not set') ?></div>
                    
                    <div class="info-label">Contact Number</div>
                    <div class="info-value"><?= htmlspecialchars($guest['phone'] ?? 'Not set') ?></div>

                    <div class="d-flex gap-2 mt-auto">
                        <a href="edit.php?id=<?= $guest['id'] ?>" class="btn btn-sm btn-outline-dark flex-grow-1 py-2" style="border-radius: 12px;">Modify</a>
                        
                        <button type="button" 
                                onclick="confirmDelete(<?= $guest['id'] ?>, '<?= addslashes($displayName) ?>')" 
                                class="btn btn-sm btn-outline-danger px-3" 
                                style="border-radius: 12px;">
                            <i class="bi bi-trash"></i>
                        </button>
                        
                        <a href="../bookings/create.php?guest_id=<?= $guest['id'] ?>" class="btn btn-sm btn-dark px-3" style="border-radius: 12px;">
                            <i class="bi bi-calendar-check"></i>
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function confirmDelete(id, name) {
    Swal.fire({
        title: '<span style="font-family: serif;">Remove Member?</span>',
        html: `Are you sure you want to remove <b>${name}</b> from the directory?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#1a1a1a',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, Remove',
        borderRadius: '25px'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = 'delete.php?id=' + id;
        }
    })
}
</script>

<?php include '../includes/footer.php'; ?>