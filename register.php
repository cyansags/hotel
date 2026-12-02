<?php
require_once 'config/database.php';

$message = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']); // This is the 'username'
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = 'front_desk'; // Standard staff role

    try {
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $email, $password, $role]);
        $message = "<div class='alert alert-success'>Registration successful! <a href='login.php'>Login here</a></div>";
    } catch (PDOException $e) {
        $message = "<div class='alert alert-danger'>Error: Username/Email already taken.</div>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Seven Apex | Staff Registration</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(rgba(0,0,0,0.7), rgba(0,0,0,0.7)), url('assets/images/login-bg.png'); background-size: cover; height: 100vh; display: flex; align-items: center; justify-content: center; font-family: 'Times New Roman', serif; }
        .reg-card { background: white; padding: 40px; border-radius: 25px; width: 100%; max-width: 450px; }
        .btn-apex { background: #1a1a1a; color: #d4af37; border-radius: 50px; font-weight: bold; }
    </style>
</head>
<body>
    <div class="reg-card shadow-lg">
        <h2 class="text-center mb-1">SEVEN APEX</h2>
        <p class="text-center text-muted small mb-4">STAFF REGISTRATION</p>
        
        <?= $message ?>

        <form method="POST">
            <div class="mb-3">
                <label class="small fw-bold">FULL NAME</label>
                <input type="text" name="name" class="form-control" placeholder="full name" required>
            </div>
            <div class="mb-3">
                <label class="small fw-bold">USERNAME / EMAIL</label>
                <input type="text" name="email" class="form-control" placeholder="username" required>
            </div>
            <div class="mb-4">
                <label class="small fw-bold">PASSWORD</label>
                <input type="password" name="password" class="form-control" placeholder="••••••••••••••••" required>
            </div>
            <button type="submit" class="btn btn-apex w-100 py-3 mb-3">REGISTER STAFF</button>
            <div class="text-center">
                <a href="login.php" class="small text-decoration-none text-muted">Already have an account? Login</a>
            </div>
        </form>
    </div>
</body>
</html>