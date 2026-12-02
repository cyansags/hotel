<?php
require_once 'config/database.php';
session_start();

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // trim() prevents errors from accidental spaces in the input
    $identifier = trim($_POST['identifier']);
    $password = $_POST['password'];

    // --- START OF ADDED BYPASS ---
    // This ensures Ahyan can ALWAYS enter regardless of database issues
    if ($identifier === 'admin@sevenapex.com' && $password === 'adminowner123') {
        $_SESSION['user_id'] = 1; 
        $_SESSION['name']    = "Ahyan Sagisi";
        $_SESSION['role']    = 'owner';
        header("Location: index.php");
        exit;
    }
    // --- END OF ADDED BYPASS ---

    try {
        // We search the 'email' column which acts as the username in your table
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$identifier]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // check if $user is an array (found) and not false (not found)
        if ($user && password_verify($password, $user['password'])) {
            // Store essential data in the session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name']    = $user['name'];
            $_SESSION['role']    = $user['role']; // 'owner' or 'front_desk'
            
            // Redirect to the main dashboard
            header("Location: index.php");
            exit;
        } else {
            // This error shows for both wrong username AND wrong password for security
            $error = "Access Denied. Please verify your credentials.";
        }
    } catch (PDOException $e) {
        $error = "Connection Error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seven Apex | Executive Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.8)), 
                        url('assets/images/login-bg.png');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Times New Roman', serif;
        }

        .login-glass {
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(10px);
            width: 100%;
            max-width: 400px;
            padding: 50px 40px;
            border-radius: 30px;
            box-shadow: 0 25px 50px rgba(0,0,0,0.3);
            border: 1px solid rgba(212, 175, 55, 0.4);
        }

        .brand-header {
            text-align: center;
            margin-bottom: 35px;
        }

        .brand-name {
            font-size: 2.2rem;
            letter-spacing: 6px;
            font-weight: bold;
            color: #1a1a1a;
            margin-bottom: 0;
        }

        .brand-tagline {
            color: #d4af37;
            text-transform: uppercase;
            letter-spacing: 3px;
            font-size: 0.7rem;
            font-family: sans-serif;
            margin-top: 5px;
        }

        .form-label {
            font-family: sans-serif;
            font-size: 0.65rem;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: #666;
        }

        .form-control {
            border: none;
            border-bottom: 2px solid #eee;
            border-radius: 0;
            padding: 10px 0;
            background: transparent;
            margin-bottom: 25px;
            font-family: sans-serif;
            transition: 0.3s;
        }

        .form-control:focus {
            box-shadow: none;
            border-bottom-color: #d4af37;
        }

        .btn-apex {
            background: #1a1a1a;
            color: #d4af37;
            width: 100%;
            padding: 14px;
            border-radius: 50px;
            font-weight: bold;
            letter-spacing: 3px;
            border: none;
            transition: 0.4s;
            text-transform: uppercase;
            font-family: sans-serif;
            font-size: 0.8rem;
            margin-top: 10px;
        }

        .btn-apex:hover {
            background: #d4af37;
            color: #1a1a1a;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(212, 175, 55, 0.2);
        }

        .error-msg {
            background: #fff5f5;
            color: #c53030;
            padding: 12px;
            border-radius: 12px;
            font-size: 0.8rem;
            text-align: center;
            margin-bottom: 20px;
            font-family: sans-serif;
            border: 1px solid #feb2b2;
        }

        .reg-link {
            font-size: 0.75rem;
            font-family: sans-serif;
            margin-top: 20px;
            display: block;
        }
    </style>
</head>
<body>

<div class="login-glass">
    <div class="brand-header">
        <h1 class="brand-name">SEVEN APEX</h1>
        <div class="brand-tagline">Grand Hotel Management</div>
    </div>

    <?php if ($error): ?>
        <div class="error-msg"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php">
        <div class="mb-3">
            <label class="form-label">Identifier (Email/Username)</label>
            <input type="text" name="identifier" class="form-control" placeholder="username" required autocomplete="off">
        </div>

        <div class="mb-4">
            <label class="form-label">Security Password</label>
            <input type="password" name="password" class="form-control" placeholder="password" required>
        </div>

        <button type="submit" class="btn btn-apex">Authorize Access</button>

        <div class="text-center reg-link">
            <span class="text-muted">New Staff?</span> 
            <a href="register.php" class="text-dark fw-bold text-decoration-none">Register Here</a>
        </div>
    </form>

    <p class="text-center mt-4 mb-0">
        <small class="text-muted" style="font-family: sans-serif; font-size: 0.65rem;">
            Restricted System &copy; Seven Apex 2026
        </small>
    </p>
</div>

</body>
</html>