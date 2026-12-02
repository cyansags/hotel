<?php
require_once 'config/database.php';
session_start();

// SECURITY: Only the Owner can see the money reports
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'owner') {
    header("Location: index.php?error=unauthorized");
    exit;
}

try {
    // 1. Get Overall Financial Stats (Joining with rooms to get the price)
    $overall = $pdo->query("
        SELECT 
            COUNT(b.id) as total_bookings, 
            SUM(r.price) as total_revenue 
        FROM bookings b
        JOIN rooms r ON b.room_id = r.id
    ")->fetch();

    // 2. Revenue Breakdown by Room Type (This one stays similar but ensure JOIN is correct)
    $typeBreakdown = $pdo->query("
        SELECT 
            r.type, 
            COUNT(b.id) as booking_count, 
            SUM(r.price) as revenue 
        FROM bookings b
        JOIN rooms r ON b.room_id = r.id
        GROUP BY r.type
        ORDER BY revenue DESC
    ")->fetchAll();

    // 3. Current Occupancy Percentage
    $occupancy = $pdo->query("
        SELECT 
            (SELECT COUNT(*) FROM rooms WHERE status = 'occupied') as occupied,
            (SELECT COUNT(*) FROM rooms) as total
    ")->fetch();
    
    $occupancyRate = ($occupancy['total'] > 0) ? round(($occupancy['occupied'] / $occupancy['total']) * 100) : 0;

} catch (PDOException $e) {
    die("Report Error: " . $e->getMessage());
}

include 'includes/header.php';
?>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-5">
        <div>
            <h1 class="fw-bold" style="font-family: 'Times New Roman', serif;">Revenue & Insights</h1>
            <p class="text-muted">Financial performance of Seven Apex Grand Hotel.</p>
        </div>
        <button onclick="window.print()" class="btn btn-outline-dark rounded-pill px-4">
            <i class="bi bi-printer"></i> Print Report
        </button>
    </div>

    <div class="row g-4 mb-5">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-dark text-white">
                <small class="text-uppercase opacity-75 fw-bold">Total Lifetime Revenue</small>
                <h2 class="display-6 fw-bold mt-2">₱<?= number_format($overall['total_revenue'] ?? 0, 2) ?></h2>
                <div class="mt-3 small text-success"><i class="bi bi-graph-up"></i> All-time earnings</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <small class="text-uppercase text-muted fw-bold">Occupancy Rate</small>
                <h2 class="display-6 fw-bold mt-2"><?= $occupancyRate ?>%</h2>
                <div class="progress mt-3" style="height: 6px;">
                    <div class="progress-bar bg-primary" style="width: <?= $occupancyRate ?>%"></div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <small class="text-uppercase text-muted fw-bold">Total Reservations</small>
                <h2 class="display-6 fw-bold mt-2"><?= $overall['total_bookings'] ?></h2>
                <div class="mt-3 small text-muted">Successful check-ins</div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="fw-bold mb-0">Performance by Category</h5>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-4">Room Category</th>
                                <th>Bookings</th>
                                <th class="text-end pe-4">Revenue Generated</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($typeBreakdown as $row): ?>
                            <tr>
                                <td class="ps-4">
                                    <span class="fw-bold"><?= $row['type'] ?></span>
                                </td>
                                <td><?= $row['booking_count'] ?> stays</td>
                                <td class="text-end pe-4 fw-bold text-success">
                                    ₱<?= number_format($row['revenue'], 2) ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <div class="card border-0 bg-light rounded-4 p-4">
                <h5 class="fw-bold"><i class="bi bi-lightbulb text-warning"></i> Owner's Tip</h5>
                <hr>
                <?php 
                    $topType = $typeBreakdown[0]['type'] ?? 'N/A';
                    echo "<p>Your <strong>$topType</strong> rooms are currently your highest earners. Consider increasing the price of these rooms during peak seasons to maximize profit.</p>";
                ?>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>