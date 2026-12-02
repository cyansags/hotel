<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Access levels
$isLoggedIn = isset($_SESSION['user_id']);
$isOwner = (isset($_SESSION['role']) && $_SESSION['role'] === 'owner');
// Staff and Admin can manage day-to-day operations
$canManage = (isset($_SESSION['role']) && ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'owner' || $_SESSION['role'] === 'staff'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seven Apex Grand Hotel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        .nav-link { font-weight: 500; transition: color 0.2s; }
        .nav-link:hover { color: #0d6efd !important; }
        .navbar-brand { letter-spacing: 1px; }
    </style>
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom shadow-sm py-3">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold text-dark" href="/hotel/index.php">
                <i class="bi bi-building-fill-check text-primary"></i> SEVEN APEX, Inc.
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <?php if($isLoggedIn): ?>
                        <li class="nav-item"><a class="nav-link" href="/hotel/index.php">Dashboard</a></li>
                        <li class="nav-item"><a class="nav-link" href="/hotel/rooms/index.php">Rooms</a></li>
                        <li class="nav-item"><a class="nav-link" href="/hotel/guests/index.php">Guests</a></li>
                        <li class="nav-item"><a class="nav-link" href="/hotel/bookings/index.php">Bookings</a></li>
                        <li class="nav-item"><a class="nav-link" href="/hotel/calendar.php">Schedule</a></li>

                        <?php if ($isOwner): ?>
                            <li class="nav-item ms-lg-2 border-start ps-lg-3">
                                <a class="nav-link text-primary fw-bold" href="/hotel/users.php">
                                    <i class="bi bi-people-fill"></i> Staff
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link text-success fw-bold" href="/hotel/reports.php">
                                    <i class="bi bi-bar-chart-fill"></i> Reports
                                </a>
                            </li>
                        <?php endif; ?>

                        <li class="nav-item ms-lg-3">
                            <a class="btn btn-outline-danger btn-sm rounded-pill px-3" href="/hotel/logout.php">
                                <i class="bi bi-box-arrow-right"></i> Logout
                            </a>
                        </li>

                    <?php else: ?>
                        <li class="nav-item">
                            <a class="btn btn-primary btn-sm rounded-pill px-4" href="/hotel/login.php">Staff Login</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
    <div class="container mt-4">