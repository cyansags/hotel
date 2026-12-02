<?php
require_once '../config/database.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

// 1. Fetch Guest Data Safely
$guest = null;
if (isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM guests WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $guest = $stmt->fetch();
}

if (!$guest) {
    header("Location: index.php");
    exit;
}

// 2. Handle Update Logic
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $stmt = $pdo->prepare("UPDATE guests SET name = ?, email = ?, phone = ?, status = ? WHERE id = ?");
        if ($stmt->execute([$_POST['name'], $_POST['email'], $_POST['phone'], $_POST['status'], $_GET['id']])) {
            header("Location: index.php?success=updated");
            exit;
        }
    } catch (PDOException $e) {
        $error = "Update failed: " . $e->getMessage();
    }
}

include '../includes/header.php';
?>

<style>
    body { background: #fdfdfb; }
    
    .profile-container {
        max-width: 900px;
        margin: 40px auto;
        background: white;
        border-radius: 40px;
        overflow: hidden;
        box-shadow: 0 40px 80px rgba(0,0,0,0.08);
        display: flex;
        min-height: 550px;
    }

    /* Left Aesthetic Profile Side */
    .profile-side {
        width: 35%;
        background: #1a1a1a;
        padding: 50px;
        color: white;
        text-align: center;
        display: flex;
        flex-direction: column;
        justify-content: center;
        border-right: 1px solid rgba(212, 175, 55, 0.2);
    }

    .profile-initial {
        width: 100px;
        height: 100px;
        background: #d4af37;
        color: #1a1a1a;
        font-size: 3rem;
        font-family: 'Times New Roman', serif;
        border-radius: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 25px;
        box-shadow: 0 10px 20px rgba(212, 175, 55, 0.3);
    }

    /* FIXED: Visibility for "Regular Member" text */
    .member-status-text {
        color: #d4af37 !important;
        background: transparent !important;
        font-weight: bold;
        letter-spacing: 2px;
        text-transform: uppercase;
        font-size: 0.8rem;
        margin-top: 10px;
        display: block;
    }

    /* Right Form Side */
    .form-side { width: 65%; padding: 60px; }

    .luxury-input {
        border: none;
        border-bottom: 2px solid #f0f0f0;
        border-radius: 0;
        padding: 12px 0;
        font-size: 1.1rem;
        transition: 0.3s;
        background: transparent;
    }

    .luxury-input:focus {
        box-shadow: none;
        border-bottom: 2px solid #d4af37;
    }

    .tier-label {
        font-size: 0.75rem;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 2px;
        color: #d4af37;
        margin-bottom: 5px;
        display: block;
    }

    .btn-update {
        background: #1a1a1a;
        color: white;
        border: none;
        padding: 15px 40px;
        border-radius: 50px;
        font-weight: bold;
        letter-spacing: 1px;
        transition: 0.3s;
    }

    .btn-update:hover {
        background: #d4af37;
        transform: translateY(-3px);
        color: #1a1a1a;
    }
</style>

<div class="container">
    <div class="profile-container">
        <div class="profile-side">
            <div class="profile-initial">
                <?= strtoupper(substr($guest['name'] ?? 'G', 0, 1)) ?>
            </div>
            <h3 style="font-family: 'Times New Roman', serif;"><?= htmlspecialchars($guest['name'] ?? 'Guest') ?></h3>
            
            <span class="member-status-text">
                <?= htmlspecialchars($guest['status'] ?? 'Regular') ?> Member
            </span>
            
            <hr style="border-color: rgba(212, 175, 55, 0.3); margin: 25px 0;">
            <p class="small opacity-50" style="letter-spacing: 1px;">Profile ID: #7A-<?= str_pad($guest['id'], 4, '0', STR_PAD_LEFT) ?></p>
        </div>

        <div class="form-side">
            <h2 class="fw-bold mb-5" style="font-family: 'Times New Roman', serif;">Update Member Profile</h2>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-danger small mb-4 border-0 shadow-sm"><?= $error ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-4">
                    <label class="tier-label">Full Name</label>
                    <input type="text" name="name" class="form-control luxury-input" value="<?= htmlspecialchars($guest['name'] ?? '') ?>" required>
                </div>

                <div class="mb-4">
                    <label class="tier-label">Email Contact</label>
                    <input type="email" name="email" class="form-control luxury-input" value="<?= htmlspecialchars($guest['email'] ?? '') ?>" required>
                </div>

                <div class="mb-4">
                    <label class="tier-label">Phone Number</label>
                    <input type="text" name="phone" class="form-control luxury-input" value="<?= htmlspecialchars($guest['phone'] ?? '') ?>" required>
                </div>

                <div class="mb-5">
                    <label class="tier-label">Membership Tier</label>
                    <select name="status" class="form-select luxury-input">
                        <option value="Regular" <?= ($guest['status'] ?? '') == 'Regular' ? 'selected' : '' ?>>Regular Guest</option>
                        <option value="VIP" <?= ($guest['status'] ?? '') == 'VIP' ? 'selected' : '' ?>>VIP Elite</option>
                        <option value="Apex" <?= ($guest['status'] ?? '') == 'Apex' ? 'selected' : '' ?>>Apex Platinum</option>
                    </select>
                </div>

                <div class="d-flex align-items-center justify-content-between">
                    <a href="index.php" class="text-muted small fw-bold text-decoration-none">DISCARD CHANGES</a>
                    <button type="submit" class="btn btn-update shadow">SAVE PROFILE</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>