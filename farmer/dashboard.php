<?php
// C:\Users\kisho\.gemini\antigravity\scratch\smart-agri-transport\farmer\dashboard.php

require_once __DIR__ . '/../includes/auth.php';
$farmer_user = require_role('farmer');
$farmer_profile = $farmer_user['profile'];

global $conn, $is_mocked;
$farmer_id = $farmer_profile['id'];

$active_bookings = [];
$total_spend = 0.00;
$delivered_count = 0;
$pending_count = 0;

if (!$is_mocked) {
    try {
        // Fetch active bookings
        $stmt = $conn->prepare("SELECT * FROM bookings WHERE farmer_id = ? ORDER BY id DESC");
        $stmt->execute([$farmer_id]);
        $all_bookings = $stmt->fetchAll();
        
        // Compute stats
        foreach ($all_bookings as $b) {
            if (in_array($b['status'], ['pending', 'allocated', 'in_transit'])) {
                $active_bookings[] = $b;
            }
            if ($b['status'] === 'delivered') {
                $delivered_count++;
                $total_spend += $b['price'];
            }
            if ($b['status'] === 'pending') {
                $pending_count++;
            }
        }
    } catch (PDOException $e) {
        error_log("Farmer dashboard query failed: " . $e->getMessage());
    }
} else {
    // Mock dashboard stats
    foreach ($_SESSION['mock_bookings'] as $b) {
        if ($b['farmer_id'] == $farmer_id) {
            if (in_array($b['status'], ['pending', 'allocated', 'in_transit'])) {
                $active_bookings[] = $b;
            }
            if ($b['status'] === 'delivered') {
                $delivered_count++;
                $total_spend += $b['price'];
            }
            if ($b['status'] === 'pending') {
                $pending_count++;
            }
        }
    }
}

$active_count = count($active_bookings);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="row g-4">
        <!-- Sidebar Navigation Dashboard -->
        <div class="col-lg-3">
            <div class="glass-card p-3 h-100">
                <div class="text-center py-3 border-bottom mb-3">
                    <i class="fa-solid fa-user-gear text-success display-6 mb-2"></i>
                    <h5 class="fw-bold mb-0"><?= htmlspecialchars($farmer_user['name']) ?></h5>
                    <span class="badge bg-success-subtle text-success small mt-1">Farmer Portal</span>
                </div>
                <div class="d-flex flex-column gap-1">
                    <a href="/farmer/dashboard.php" class="sidebar-link active"><i class="fa-solid fa-gauge"></i> Dashboard Overview</a>
                    <a href="/farmer/book.php" class="sidebar-link"><i class="fa-solid fa-truck-pickup"></i> Book Transport</a>
                    <a href="/farmer/history.php" class="sidebar-link"><i class="fa-solid fa-clock-rotate-left"></i> Booking History</a>
                    <a href="/logout.php" class="sidebar-link text-danger"><i class="fa-solid fa-right-from-bracket"></i> Sign Out</a>
                </div>
            </div>
        </div>

        <!-- Dashboard Content Area -->
        <div class="col-lg-9">
            <!-- Header greeting -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="fw-bold text-primary mb-1">Farmer Dashboard</h2>
                    <p class="text-muted small">Manage agricultural transport requests and live crop shipments.</p>
                </div>
                <a href="/farmer/book.php" class="btn btn-primary"><i class="fa-solid fa-plus me-2"></i>New Transport Request</a>
            </div>

            <!-- Stats grid -->
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="stats-card">
                        <div>
                            <p class="text-muted small mb-1">Active Deliveries</p>
                            <h3 class="fw-bold text-primary mb-0"><?= $active_count ?></h3>
                        </div>
                        <div class="stats-icon blue">
                            <i class="fa-solid fa-truck-fast"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stats-card">
                        <div>
                            <p class="text-muted small mb-1">Crops Delivered</p>
                            <h3 class="fw-bold text-success mb-0"><?= $delivered_count ?></h3>
                        </div>
                        <div class="stats-icon green">
                            <i class="fa-solid fa-circle-check"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stats-card">
                        <div>
                            <p class="text-muted small mb-1">Logistics Spend</p>
                            <h3 class="fw-bold text-success mb-0">₹<?= number_format($total_spend, 2) ?></h3>
                        </div>
                        <div class="stats-icon orange">
                            <i class="fa-solid fa-indian-rupee-sign"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Active bookings section -->
            <div class="glass-card p-4">
                <h5 class="fw-bold text-primary mb-3"><i class="fa-solid fa-clock me-2"></i>Active Transit Status</h5>
                
                <?php if (empty($active_bookings)): ?>
                    <div class="text-center py-5">
                        <i class="fa-solid fa-calendar-times text-muted display-6 mb-3"></i>
                        <p class="fw-semibold">No active transport requests currently.</p>
                        <p class="small text-muted">Click "New Transport Request" above to request a vehicle pickup for your crops.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Crop details</th>
                                    <th>Route</th>
                                    <th>Estimated Cost</th>
                                    <th>Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($active_bookings as $booking): ?>
                                    <tr>
                                        <td><strong>#<?= $booking['id'] ?></strong></td>
                                        <td>
                                            <span class="fw-semibold"><?= htmlspecialchars($booking['crop_type']) ?></span><br>
                                            <small class="text-muted"><?= htmlspecialchars($booking['crop_weight']) ?> Tons</small>
                                        </td>
                                        <td>
                                            <small class="fw-semibold">From:</small> <?= htmlspecialchars($booking['pickup_location']) ?><br>
                                            <small class="fw-semibold">To:</small> <?= htmlspecialchars($booking['delivery_location']) ?>
                                        </td>
                                        <td><span class="text-success fw-bold">₹<?= number_format($booking['price'], 2) ?></span></td>
                                        <td>
                                            <span class="badge-status status-<?= $booking['status'] ?>"><?= $booking['status'] ?></span>
                                        </td>
                                        <td class="text-end">
                                            <div class="d-flex gap-1 justify-content-end">
                                                <?php if ($booking['status'] === 'in_transit'): ?>
                                                    <a href="/farmer/track.php?id=<?= $booking['id'] ?>" class="btn btn-outline-primary btn-sm"><i class="fa-solid fa-map-location-dot me-1"></i>Track GPS</a>
                                                <?php endif; ?>
                                                <a href="/farmer/receipt.php?id=<?= $booking['id'] ?>" class="btn btn-secondary btn-sm" target="_blank"><i class="fa-solid fa-receipt me-1"></i>Invoice</a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
