<?php
require_once 'config/database.php';

// Strict Error Checking for 2026 Standards
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Security: Only an existing Owner can access this console
if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== 'owner') {
    header("Location: index.php?error=unauthorized");
    exit;
}

$current_logged_in_id = $_SESSION['user_id'] ?? 0;

// Logic: Update Role (Now includes 'owner' as an option)
if (isset($_POST['update_role'])) {
    $new_role = strtolower(trim($_POST['new_role']));
    $target_user_id = $_POST['user_id'];
    
    try {
        // We allow updating to owner now
        $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
        $stmt->execute([$new_role, $target_user_id]);
        header("Location: users.php?msg=updated");
        exit;
    } catch (PDOException $e) {
        die("Critical Update Error: " . $e->getMessage());
    }
}

// Logic: Delete User (Prevents you from deleting yourself)
if (isset($_POST['delete_user'])) {
    $target_id = $_POST['user_id'];
    if ($target_id != $current_logged_in_id) {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$target_id]);
        header("Location: users.php?msg=deleted");
    } else {
        header("Location: users.php?msg=self_delete_error");
    }
    exit;
}

// Fetch ALL staff including other Owners
$stmt = $pdo->query("SELECT id, name, email, role FROM users ORDER BY 
    CASE WHEN role = 'owner' THEN 1 ELSE 2 END, name ASC");
$staff = $stmt->fetchAll();

include 'includes/header.php';
?>

<style>
    :root { --hotel-gold: #C5A059; --glass-bg: rgba(255, 255, 255, 0.9); }
    body { background: #f4f7f6; font-family: 'Inter', sans-serif; }
    .glass-panel {
        background: var(--glass-bg);
        backdrop-filter: blur(15px);
        border: 1px solid rgba(255,255,255,0.4);
        border-radius: 24px;
        box-shadow: 0 20px 40px rgba(0,0,0,0.08);
    }
    .staff-row { transition: 0.2s; border-bottom: 1px solid #eee; }
    .staff-row:hover { background: rgba(197, 160, 89, 0.05); }
    .owner-row { background: rgba(0, 0, 0, 0.02); }
    .badge-owner { background: #000; color: #fff; }
</style>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-5">
        <div>
            <h1 class="fw-bold mb-1">Administrative Control</h1>
            <p class="text-muted">Manage roles for Seven Apex Grand Hotel Owners and Staff.</p>
        </div>
        <a href="index.php" class="btn btn-dark rounded-pill px-4">Exit Console</a>
    </div>

    <?php if (isset($_GET['msg'])): ?>
        <div class="alert alert-dark border-0 rounded-4 shadow-sm mb-4">
            <?php 
                if($_GET['msg'] == 'updated') echo "✓ Permissions updated successfully.";
                if($_GET['msg'] == 'deleted') echo "✕ Account removed from system.";
                if($_GET['msg'] == 'self_delete_error') echo "⚠ Security: You cannot delete your own owner account.";
            ?>
        </div>
    <?php endif; ?>

    <div class="glass-panel p-4">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr class="text-secondary small fw-bold">
                        <th class="ps-3 pb-3">IDENTITY</th>
                        <th class="pb-3">EMAIL</th>
                        <th class="pb-3">ACCESS LEVEL</th>
                        <th class="pb-3 text-end pe-4">AUTHORIZATION</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($staff as $person): 
                        $role = strtolower(trim($person['role']));
                        $isSelf = ($person['id'] == $current_logged_in_id);
                    ?>
                    <tr class="staff-row <?= $role == 'owner' ? 'owner-row' : '' ?>">
                        <td class="ps-3 py-4">
                            <span class="fw-bold"><?= htmlspecialchars($person['name']) ?></span>
                            <?= $isSelf ? '<span class="ms-1 badge bg-secondary" style="font-size:0.6rem">YOU</span>' : '' ?>
                        </td>
                        <td class="text-muted small"><?= htmlspecialchars($person['email']) ?></td>
                        <td>
                            <?php
                                $badgeClass = match($role) {
                                    'owner' => 'badge-owner',
                                    'admin' => 'bg-primary',
                                    'receptionist' => 'bg-info text-dark',
                                    default => 'bg-light text-dark border'
                                };
                            ?>
                            <span class="badge rounded-pill <?= $badgeClass ?> px-3 py-2">
                                <?= strtoupper($role) ?>
                            </span>
                        </td>
                        <td class="text-end pe-4">
                            <form method="POST" class="d-inline-flex gap-2">
                                <input type="hidden" name="user_id" value="<?= $person['id'] ?>">
                                <select name="new_role" class="form-select form-select-sm rounded-pill" style="width: 130px;">
                                    <option value="owner" <?= $role == 'owner' ? 'selected' : '' ?>>Owner</option>
                                    <option value="admin" <?= $role == 'admin' ? 'selected' : '' ?>>Admin</option>
                                    <option value="receptionist" <?= $role == 'receptionist' ? 'selected' : '' ?>>Receptionist</option>
                                    <option value="staff" <?= $role == 'staff' ? 'selected' : '' ?>>Staff</option>
                                </select>
                                <button name="update_role" class="btn btn-sm btn-outline-dark rounded-circle">
                                    <i class="bi bi-check-lg"></i>
                                </button>
                            </form>

                            <?php if (!$isSelf): ?>
                            <form method="POST" class="d-inline" onsubmit="return confirm('Revoke all access for this user?');">
                                <input type="hidden" name="user_id" value="<?= $person['id'] ?>">
                                <button name="delete_user" class="btn btn-link text-danger ms-2"><i class="bi bi-trash3"></i></button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>