<?php
// C:\Users\kisho\.gemini\antigravity\scratch\smart-agri-transport\admin\dashboard.php

require_once __DIR__ . '/../includes/auth.php';
$admin_user = require_role('admin');

global $conn, $is_mocked;

$total_bookings = 0;
$total_revenue = 0.00;
$farmers_count = 0;
$providers_count = 0;
$vehicles_count = 0;
$recent_bookings = [];

if (!$is_mocked) {
    try {
        // Compute stats
        $total_bookings = $conn->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
        $total_revenue = $conn->query("SELECT SUM(amount) FROM payments WHERE status = 'paid'")->fetchColumn() ?: 0;
        $farmers_count = $conn->query("SELECT COUNT(*) FROM farmers")->fetchColumn();
        $providers_count = $conn->query("SELECT COUNT(*) FROM transport_providers")->fetchColumn();
        $vehicles_count = $conn->query("SELECT COUNT(*) FROM vehicles")->fetchColumn();
        
        $stmt = $conn->query("SELECT b.*, f.phone, u.name as farmer_name FROM bookings b JOIN farmers f ON b.farmer_id = f.id JOIN users u ON f.user_id = u.id ORDER BY b.id DESC LIMIT 5");
        $recent_bookings = $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Admin stats query failed: " . $e->getMessage());
    }
} else {
    // Mock Stats
    $total_bookings = count($_SESSION['mock_bookings']);
    foreach ($_SESSION['mock_payments'] as $p) {
        if ($p['status'] === 'paid') {
            $total_revenue += $p['amount'];
        }
    }
    $farmers_count = count($_SESSION['mock_farmers']);
    $providers_count = count($_SESSION['mock_providers']);
    $vehicles_count = count($_SESSION['mock_vehicles']);
    
    // Sort mock bookings for recent list
    $mock_b_list = $_SESSION['mock_bookings'];
    usort($mock_b_list, function($a, $b) {
        return $b['id'] - $a['id'];
    });
    $recent_slice = array_slice($mock_b_list, 0, 5);
    
    foreach ($recent_slice as $b) {
        $farmer = $_SESSION['mock_farmers'][$b['farmer_id']];
        $user = $_SESSION['mock_users'][$farmer['user_id']];
        
        $b_data = $b;
        $b_data['farmer_name'] = $user['name'];
        $b_data['phone'] = $farmer['phone'];
        $recent_bookings[] = $b_data;
    }
}

// Chart Data (Mocking monthly growth metrics)
$chart_months = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul"];
$chart_bookings = [24, 45, 52, 75, 98, 120, 145];
$chart_revenue = [12000, 24000, 31000, 55000, 80000, 110000, 142000];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="row g-4">
        <!-- Sidebar Navigation Dashboard -->
        <div class="col-lg-3">
            <div class="glass-card p-3 h-100">
                <div class="text-center py-3 border-bottom mb-3">
                    <i class="fa-solid fa-screwdriver-wrench text-primary display-6 mb-2"></i>
                    <h5 class="fw-bold mb-0">Control Room</h5>
                    <span class="badge bg-primary-subtle text-primary small mt-1">Platform Admin</span>
                </div>
                <div class="d-flex flex-column gap-1">
                    <a href="/admin/dashboard.php" class="sidebar-link active"><i class="fa-solid fa-gauge"></i> Admin Dashboard</a>
                    <a href="/admin/users.php" class="sidebar-link"><i class="fa-solid fa-users"></i> Manage Users</a>
                    <a href="/admin/vehicles.php" class="sidebar-link"><i class="fa-solid fa-truck"></i> Manage Fleet</a>
                    <a href="/admin/bookings.php" class="sidebar-link"><i class="fa-solid fa-calendar-check"></i> Bookings Queue</a>
                    <a href="/admin/payments.php" class="sidebar-link"><i class="fa-solid fa-wallet"></i> Payments Log</a>
                    <a href="/admin/reports.php" class="sidebar-link"><i class="fa-solid fa-chart-pie"></i> Reports Center</a>
                    <a href="/admin/settings.php" class="sidebar-link"><i class="fa-solid fa-gears"></i> Platform Settings</a>
                    <a href="/logout.php" class="sidebar-link text-danger"><i class="fa-solid fa-right-from-bracket"></i> Sign Out</a>
                </div>
            </div>
        </div>

        <!-- Admin Dashboard Area -->
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="fw-bold text-primary mb-1">Control Room Dashboard</h2>
                    <p class="text-muted small">Overview of agricultural logistics, total registered partners, and platforms KPIs.</p>
                </div>
            </div>

            <!-- Stats grid -->
            <div class="row g-3 mb-4">
                <div class="col-md-3 col-6">
                    <div class="stats-card">
                        <div>
                            <p class="text-muted small mb-1">Total Bookings</p>
                            <h4 class="fw-bold text-primary mb-0"><?= $total_bookings ?></h4>
                        </div>
                        <div class="stats-icon blue">
                            <i class="fa-solid fa-calendar-days"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stats-card">
                        <div>
                            <p class="text-muted small mb-1">Total Revenue</p>
                            <h4 class="fw-bold text-success mb-0">₹<?= number_format($total_revenue, 2) ?></h4>
                        </div>
                        <div class="stats-icon green">
                            <i class="fa-solid fa-indian-rupee-sign"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stats-card">
                        <div>
                            <p class="text-muted small mb-1">Farmers / Partners</p>
                            <h4 class="fw-bold text-primary mb-0"><?= $farmers_count ?> / <?= $providers_count ?></h4>
                        </div>
                        <div class="stats-icon orange">
                            <i class="fa-solid fa-users"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stats-card">
                        <div>
                            <p class="text-muted small mb-1">Vehicles Fleet</p>
                            <h4 class="fw-bold text-primary mb-0"><?= $vehicles_count ?></h4>
                        </div>
                        <div class="stats-icon red">
                            <i class="fa-solid fa-truck-moving"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Analytics Charts -->
            <div class="row g-4 mb-4">
                <div class="col-md-7">
                    <div class="glass-card p-4 h-100">
                        <h5 class="fw-bold text-primary mb-3"><i class="fa-solid fa-chart-line me-2"></i>Monthly Gross Revenue</h5>
                        <div style="height: 250px; position: relative;">
                            <canvas id="revenueChart"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-md-5">
                    <div class="glass-card p-4 h-100 text-center">
                        <h5 class="fw-bold text-primary mb-3 text-start"><i class="fa-solid fa-chart-pie me-2"></i>Crops Distribution</h5>
                        <div style="height: 220px; position: relative;" class="d-flex align-items-center justify-content-center">
                            <canvas id="cropsChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent bookings logs -->
            <div class="glass-card p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold text-primary mb-0"><i class="fa-solid fa-bell me-2"></i>Recent Booking Requests</h5>
                    <a href="/admin/bookings.php" class="btn btn-outline-primary btn-sm">Manage Queue</a>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-hover small">
                        <thead>
                            <tr>
                                <th>Ref</th>
                                <th>Farmer</th>
                                <th>Crop Info</th>
                                <th>Transit Route</th>
                                <th>Cost</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_bookings as $b): ?>
                                <tr>
                                    <td><strong>#<?= $b['id'] ?></strong></td>
                                    <td>
                                        <span class="fw-semibold"><?= htmlspecialchars($b['farmer_name']) ?></span><br>
                                        <small class="text-muted"><?= htmlspecialchars($b['phone']) ?></small>
                                    </td>
                                    <td>
                                        <span class="fw-semibold"><?= htmlspecialchars($b['crop_type']) ?></span><br>
                                        <small class="text-muted"><?= htmlspecialchars($b['crop_weight']) ?> Tons</small>
                                    </td>
                                    <td>
                                        <small class="text-muted">From:</small> <?= htmlspecialchars($b['pickup_location']) ?><br>
                                        <small class="text-muted">To:</small> <?= htmlspecialchars($b['delivery_location']) ?>
                                    </td>
                                    <td><span class="text-success fw-bold">₹<?= number_format($b['price'], 2) ?></span></td>
                                    <td><span class="badge-status status-<?= $b['status'] ?>"><?= $b['status'] ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        // 1. Revenue Chart
        const revCtx = document.getElementById('revenueChart').getContext('2d');
        new Chart(revCtx, {
            type: 'line',
            data: {
                labels: <?= json_encode($chart_months) ?>,
                datasets: [{
                    label: 'Gross revenue (₹)',
                    data: <?= json_encode($chart_revenue) ?>,
                    borderColor: '#1E5631',
                    backgroundColor: 'rgba(30, 86, 49, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true } }
            }
        });

        // 2. Crops Chart
        const cropsCtx = document.getElementById('cropsChart').getContext('2d');
        new Chart(cropsCtx, {
            type: 'doughnut',
            data: {
                labels: ['Wheat', 'Potatoes', 'Apples', 'Others'],
                datasets: [{
                    data: [45, 30, 15, 10],
                    backgroundColor: ['#1E5631', '#1A5F7A', '#F59E0B', '#94A3B8'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 12 } } }
            }
        });
    });
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
