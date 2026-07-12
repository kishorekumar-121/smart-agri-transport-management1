<?php
// C:\Users\kisho\.gemini\antigravity\scratch\smart-agri-transport\farmer\track.php

require_once __DIR__ . '/../includes/auth.php';
$farmer_user = require_role('farmer');

$booking_id = intval($_GET['id'] ?? 0);
if ($booking_id <= 0) {
    header("Location: /farmer/dashboard.php");
    exit;
}

global $conn, $is_mocked;
$booking = null;
$vehicle = null;

if (!$is_mocked) {
    try {
        $stmt = $conn->prepare("SELECT * FROM bookings WHERE id = ? AND farmer_id = ?");
        $stmt->execute([$booking_id, $farmer_user['profile']['id']]);
        $booking = $stmt->fetch();
        
        if ($booking && $booking['vehicle_id']) {
            $v_stmt = $conn->prepare("SELECT * FROM vehicles WHERE id = ?");
            $v_stmt->execute([$booking['vehicle_id']]);
            $vehicle = $v_stmt->fetch();
        }
    } catch (PDOException $e) {
        error_log("Tracking query failed: " . $e->getMessage());
    }
} else {
    if (isset($_SESSION['mock_bookings'][$booking_id])) {
        $b = $_SESSION['mock_bookings'][$booking_id];
        if ($b['farmer_id'] == $farmer_user['profile']['id']) {
            $booking = $b;
            if ($booking['vehicle_id']) {
                $vehicle = $_SESSION['mock_vehicles'][$booking['vehicle_id']];
            }
        }
    }
}

if (!$booking || $booking['status'] !== 'in_transit') {
    header("Location: /farmer/dashboard.php?error=not_in_transit");
    exit;
}

// Determine route key for map simulation based on locations
$route_key = 'nagpur_pune';
if (stripos($booking['pickup_location'], 'bathinda') !== false) {
    $route_key = 'bathinda_delhi';
} elseif (stripos($booking['pickup_location'], 'coorg') !== false) {
    $route_key = 'coorg_mangalore';
}

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Leaflet.js Map Assets (CDN) -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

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
                    <a href="/farmer/dashboard.php" class="sidebar-link"><i class="fa-solid fa-gauge"></i> Dashboard Overview</a>
                    <a href="/farmer/book.php" class="sidebar-link"><i class="fa-solid fa-truck-pickup"></i> Book Transport</a>
                    <a href="/farmer/history.php" class="sidebar-link"><i class="fa-solid fa-clock-rotate-left"></i> Booking History</a>
                    <a href="/logout.php" class="sidebar-link text-danger"><i class="fa-solid fa-right-from-bracket"></i> Sign Out</a>
                </div>
            </div>
        </div>

        <!-- Tracking Content Area -->
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="fw-bold text-primary mb-1">Live GPS Tracking</h2>
                    <p class="text-muted small">Real-time status updates for Booking Request #<?= $booking['id'] ?></p>
                </div>
                <a href="/farmer/dashboard.php" class="btn btn-outline-primary"><i class="fa-solid fa-arrow-left me-2"></i>Back to Dashboard</a>
            </div>

            <div class="row g-4">
                <!-- Map Simulation Container -->
                <div class="col-lg-8">
                    <div class="map-container" id="trackingMap"></div>
                </div>

                <!-- Info Cards -->
                <div class="col-lg-4">
                    <div class="glass-card p-4 mb-4">
                        <h5 class="fw-bold text-primary mb-3"><i class="fa-solid fa-satellite-dish me-2"></i>GPS Coords</h5>
                        
                        <div class="bg-light p-3 rounded mb-3 border">
                            <div class="row g-2 small text-dark">
                                <div class="col-5">Latitude:</div>
                                <div class="col-7 text-end fw-bold text-success"><span id="gps-lat">0.00000</span></div>
                                <div class="col-5">Longitude:</div>
                                <div class="col-7 text-end fw-bold text-success"><span id="gps-lng">0.00000</span></div>
                                <div class="col-5">Updated At:</div>
                                <div class="col-7 text-end text-muted"><span id="gps-updated">--:--:--</span></div>
                            </div>
                        </div>
                        
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="d-inline-block bg-success rounded-circle" style="width: 10px; height: 10px; animation: pulse 1.5s infinite;"></span>
                            <span class="small fw-semibold text-success">PULSING LIVE TELEMETRY</span>
                        </div>
                        <p class="small text-muted mb-0">Vehicle coordinates are updated automatically from the transiting vehicle dashboard.</p>
                    </div>

                    <div class="glass-card p-4">
                        <h5 class="fw-bold text-primary mb-3"><i class="fa-solid fa-truck-moving me-2"></i>Allocated Vehicle</h5>
                        <?php if ($vehicle): ?>
                            <ul class="list-unstyled mb-0 small">
                                <li class="mb-2"><strong>Model:</strong> <?= htmlspecialchars($vehicle['model']) ?></li>
                                <li class="mb-2"><strong>Vehicle No:</strong> <span class="badge bg-secondary"><?= htmlspecialchars($vehicle['vehicle_number']) ?></span></li>
                                <li class="mb-2"><strong>Capacity:</strong> <?= htmlspecialchars($vehicle['capacity_tons']) ?> Tons</li>
                                <li class="mb-0"><strong>Vehicle Class:</strong> <span class="text-uppercase text-info fw-semibold"><?= htmlspecialchars($vehicle['type']) ?></span></li>
                            </ul>
                        <?php else: ?>
                            <p class="small text-muted mb-0">Vehicle metadata is loading.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Map Animation pulse styling -->
<style>
    @keyframes pulse {
        0% { transform: scale(0.9); opacity: 0.5; }
        50% { transform: scale(1.2); opacity: 1; }
        100% { transform: scale(0.9); opacity: 0.5; }
    }
</style>

<!-- Load GPS simulation script -->
<script src="/js/map.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        // Initialize Leaflet Map
        initTrackerMap('trackingMap', '<?= $route_key ?>', true);
    });
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
