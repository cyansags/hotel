<?php
require_once '../config/database.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $stmt = $pdo->prepare("INSERT INTO guests (name, email, phone, status) VALUES (?, ?, ?, ?)");
        $stmt->execute([$_POST['name'], $_POST['email'], $_POST['phone'], $_POST['status']]);
        header("Location: index.php?success=registered");
        exit;
    } catch (PDOException $e) {
        $error = "Registration Error: " . $e->getMessage();
    }
}

include '../includes/header.php';
?>

<div class="container py-5">
    <div class="card mx-auto shadow-lg border-0" style="max-width: 500px; border-radius: 30px; overflow: hidden;">
        <div class="p-4 text-center" style="background: #1a1a1a; color: #d4af37;">
            <h6 class="text-uppercase small mb-1" style="letter-spacing: 3px;">Seven Apex</h6>
            <h2 style="font-family: 'Times New Roman', serif;">Guest Membership</h2>
        </div>

        <div class="p-5">
            <?php if (isset($error)): ?>
                <div class="alert alert-danger border-0 small mb-4"><?= $error ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-3">
                    <label class="small fw-bold text-muted text-uppercase">Full Legal Name</label>
                    <input type="text" name="name" class="form-control border-0 border-bottom rounded-0 px-0" placeholder="Enter name..." required>
                </div>
                <div class="mb-3">
                    <label class="small fw-bold text-muted text-uppercase">Email Address</label>
                    <input type="email" name="email" class="form-control border-0 border-bottom rounded-0 px-0" placeholder="email@apex.com" required>
                </div>
                <div class="mb-3">
                    <label class="small fw-bold text-muted text-uppercase">Contact Number</label>
                    <input type="text" name="phone" class="form-control border-0 border-bottom rounded-0 px-0" placeholder="+63 XXX..." required>
                </div>
                <div class="mb-4">
                    <label class="small fw-bold text-muted text-uppercase">Tier</label>
                    <select name="status" class="form-select border-0 border-bottom rounded-0 px-0">
                        <option value="Regular">Regular</option>
                        <option value="VIP">VIP</option>
                        <option value="Apex">Apex</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-dark w-100 py-3 rounded-pill fw-bold">CREATE PROFILE</button>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>