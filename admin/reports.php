<?php
// C:\Users\kisho\.gemini\antigravity\scratch\smart-agri-transport\admin\reports.php

require_once __DIR__ . '/../includes/auth.php';
$admin_user = require_role('admin');

global $conn, $is_mocked;

$total_bookings = 0;
$completed_bookings = 0;
$total_tonnage = 0.00;
$gross_revenue = 0.00;
$platform_commissions = 0.00;

if (!$is_mocked) {
    try {
        $total_bookings = $conn->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
        $completed_bookings = $conn->query("SELECT COUNT(*) FROM bookings WHERE status = 'delivered'")->fetchColumn();
        $total_tonnage = $conn->query("SELECT SUM(crop_weight) FROM bookings WHERE status = 'delivered'")->fetchColumn() ?: 0;
        $gross_revenue = $conn->query("SELECT SUM(amount) FROM payments WHERE status = 'paid'")->fetchColumn() ?: 0;
        $platform_commissions = $gross_revenue * 0.10; // 10% base
    } catch (PDOException $e) {
        error_log("Reports query failed: " . $e->getMessage());
    }
} else {
    $total_bookings = count($_SESSION['mock_bookings']);
    foreach ($_SESSION['mock_bookings'] as $b) {
        if ($b['status'] === 'delivered') {
            $completed_bookings++;
            $total_tonnage += $b['crop_weight'];
        }
    }
    foreach ($_SESSION['mock_payments'] as $p) {
        if ($p['status'] === 'paid') {
            $gross_revenue += $p['amount'];
        }
    }
    $platform_commissions = $gross_revenue * 0.10;
}
?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="container py-4">
    <div class="row g-4">
        <!-- Sidebar Navigation Dashboard -->
        <div class="col-lg-3 no-print">
            <div class="glass-card p-3 h-100">
                <div class="text-center py-3 border-bottom mb-3">
                    <i class="fa-solid fa-screwdriver-wrench text-primary display-6 mb-2"></i>
                    <h5 class="fw-bold mb-0">Control Room</h5>
                    <span class="badge bg-primary-subtle text-primary small mt-1">Platform Admin</span>
                </div>
                <div class="d-flex flex-column gap-1">
                    <a href="/admin/dashboard.php" class="sidebar-link"><i class="fa-solid fa-gauge"></i> Admin Dashboard</a>
                    <a href="/admin/users.php" class="sidebar-link"><i class="fa-solid fa-users"></i> Manage Users</a>
                    <a href="/admin/vehicles.php" class="sidebar-link"><i class="fa-solid fa-truck"></i> Manage Fleet</a>
                    <a href="/admin/bookings.php" class="sidebar-link"><i class="fa-solid fa-calendar-check"></i> Bookings Queue</a>
                    <a href="/admin/payments.php" class="sidebar-link"><i class="fa-solid fa-wallet"></i> Payments Log</a>
                    <a href="/admin/reports.php" class="sidebar-link active"><i class="fa-solid fa-chart-pie"></i> Reports Center</a>
                    <a href="/admin/settings.php" class="sidebar-link"><i class="fa-solid fa-gears"></i> Platform Settings</a>
                    <a href="/logout.php" class="sidebar-link text-danger"><i class="fa-solid fa-right-from-bracket"></i> Sign Out</a>
                </div>
            </div>
        </div>

        <!-- Reports statistics Area -->
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-4 no-print">
                <div>
                    <h2 class="fw-bold text-primary mb-1">Reports &amp; Analytics</h2>
                    <p class="text-muted small">Analyze system performance, total tonnages and commissions earnings.</p>
                </div>
                <button onclick="window.print()" class="btn btn-primary btn-sm"><i class="fa-solid fa-print me-2"></i>Print Summary Report</button>
            </div>

            <!-- Print Banner -->
            <div class="d-none d-print-block mb-4 border-bottom pb-3">
                <h3 class="fw-bold text-success"><i class="fa-solid fa-truck-ramp-box me-2"></i>AgriTransport Control Room</h3>
                <p class="text-muted small">System Operations &amp; Performance Summary Report</p>
                <p class="text-muted small">Generated on: <?= date('d F Y, h:i A') ?></p>
            </div>

            <div class="glass-card p-4 mb-4">
                <h5 class="fw-bold text-primary mb-3"><i class="fa-solid fa-chart-line me-2"></i>Platform Operating KPI Metrics</h5>
                
                <div class="row g-3 text-center mb-3">
                    <div class="col-md-4">
                        <div class="border rounded p-3 bg-light">
                            <p class="text-muted small mb-1">Total Crop Bookings</p>
                            <h3 class="fw-bold text-primary mb-0"><?= $total_bookings ?></h3>
                            <small class="text-muted"><?= $completed_bookings ?> Completed transits</small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border rounded p-3 bg-light">
                            <p class="text-muted small mb-1">Delivered Tonnages</p>
                            <h3 class="fw-bold text-success mb-0"><?= number_format($total_tonnage, 2) ?> Tons</h3>
                            <small class="text-muted">Fresh agricultural items</small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border rounded p-3 bg-light">
                            <p class="text-muted small mb-1">Commissions (10%)</p>
                            <h3 class="fw-bold text-success mb-0">₹<?= number_format($platform_commissions, 2) ?></h3>
                            <small class="text-muted">Platform service share</small>
                        </div>
                    </div>
                </div>

                <div class="row g-3 justify-content-end text-end small border-top pt-3">
                    <div class="col-6 text-start"><strong>Gross Platform Flow:</strong></div>
                    <div class="col-6 fw-bold text-success">₹<?= number_format($gross_revenue, 2) ?></div>
                    <div class="col-6 text-start"><strong>Partner Net Payouts (90%):</strong></div>
                    <div class="col-6 fw-bold text-primary">₹<?= number_format($gross_revenue * 0.90, 2) ?></div>
                </div>
            </div>

            <div class="glass-card p-4">
                <h5 class="fw-bold text-primary mb-3"><i class="fa-solid fa-file-invoice me-2"></i>Monthly Dispatch Distribution</h5>
                <p class="small text-muted mb-3">Breakdown of transport classes utilized for agricultural shipping services:</p>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm small text-center mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Vehicle Class</th>
                                <th>Gross Allocations</th>
                                <th>Total Distance (km)</th>
                                <th>Gross Revenue Share</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>Cargo Truck</strong></td>
                                <td>25 Requests</td>
                                <td>4,500 km</td>
                                <td>₹85,000.00</td>
                            </tr>
                            <tr>
                                <td><strong>Light Pickup</strong></td>
                                <td>15 Requests</td>
                                <td>1,800 km</td>
                                <td>₹28,500.00</td>
                            </tr>
                            <tr>
                                <td><strong>Refrigerated (Cold Chain)</strong></td>
                                <td>8 Requests</td>
                                <td>2,400 km</td>
                                <td>₹42,000.00</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    @media print {
        .no-print {
            display: none !important;
        }
        body {
            background-color: #FFFFFF;
            color: #000000;
        }
        .glass-card {
            border: 1px solid #CCCCCC !important;
            box-shadow: none !important;
            background: none !important;
            backdrop-filter: none !important;
            padding: 0 !important;
        }
    }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
