<?php
// C:\Users\kisho\.gemini\antigravity\scratch\smart-agri-transport\farmer\history.php

require_once __DIR__ . '/../includes/auth.php';
$farmer_user = require_role('farmer');
$farmer_profile = $farmer_user['profile'];

global $conn, $is_mocked;
$farmer_id = $farmer_profile['id'];

$history_bookings = [];

if (!$is_mocked) {
    try {
        $stmt = $conn->prepare("SELECT * FROM bookings WHERE farmer_id = ? ORDER BY id DESC");
        $stmt->execute([$farmer_id]);
        $history_bookings = $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Farmer history query failed: " . $e->getMessage());
    }
} else {
    foreach ($_SESSION['mock_bookings'] as $b) {
        if ($b['farmer_id'] == $farmer_id) {
            $history_bookings[] = $b;
        }
    }
    // Sort descending by id
    usort($history_bookings, function($a, $b) {
        return $b['id'] - $a['id'];
    });
}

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
                    <a href="/farmer/dashboard.php" class="sidebar-link"><i class="fa-solid fa-gauge"></i> Dashboard Overview</a>
                    <a href="/farmer/book.php" class="sidebar-link"><i class="fa-solid fa-truck-pickup"></i> Book Transport</a>
                    <a href="/farmer/history.php" class="sidebar-link active"><i class="fa-solid fa-clock-rotate-left"></i> Booking History</a>
                    <a href="/logout.php" class="sidebar-link text-danger"><i class="fa-solid fa-right-from-bracket"></i> Sign Out</a>
                </div>
            </div>
        </div>

        <!-- History Content Area -->
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="fw-bold text-primary mb-1">Booking History</h2>
                    <p class="text-muted small">Verify payments and access invoice archives.</p>
                </div>
                <a href="/farmer/book.php" class="btn btn-primary"><i class="fa-solid fa-plus me-2"></i>New Transport Request</a>
            </div>

            <!-- Booking list card -->
            <div class="glass-card p-4">
                <!-- Search & Filters -->
                <div class="row g-2 mb-3">
                    <div class="col-md-5">
                        <input type="text" id="searchInput" class="form-control form-control-sm" placeholder="Search by crop type or location..." onkeyup="filterTable()">
                    </div>
                    <div class="col-md-4">
                        <select id="statusFilter" class="form-select form-select-sm" onchange="filterTable()">
                            <option value="">All Statuses</option>
                            <option value="pending">Pending</option>
                            <option value="allocated">Allocated</option>
                            <option value="in_transit">In Transit</option>
                            <option value="delivered">Delivered</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>
                </div>

                <?php if (empty($history_bookings)): ?>
                    <div class="text-center py-5">
                        <i class="fa-solid fa-folder-open text-muted display-6 mb-3"></i>
                        <p class="fw-semibold">No transport history recorded.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover" id="historyTable">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Request Date</th>
                                    <th>Crop details</th>
                                    <th>Route</th>
                                    <th>Price</th>
                                    <th>Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($history_bookings as $booking): ?>
                                    <tr class="booking-row" data-status="<?= $booking['status'] ?>">
                                        <td><strong>#<?= $booking['id'] ?></strong></td>
                                        <td><small class="text-muted"><?= date('d M Y, h:i A', strtotime($booking['created_at'])) ?></small></td>
                                        <td class="crop-col">
                                            <span class="fw-semibold"><?= htmlspecialchars($booking['crop_type']) ?></span><br>
                                            <small class="text-muted"><?= htmlspecialchars($booking['crop_weight']) ?> Tons</small>
                                        </td>
                                        <td class="route-col">
                                            <small class="text-muted">From:</small> <?= htmlspecialchars($booking['pickup_location']) ?><br>
                                            <small class="text-muted">To:</small> <?= htmlspecialchars($booking['delivery_location']) ?>
                                        </td>
                                        <td><span class="text-success fw-bold">₹<?= number_format($booking['price'], 2) ?></span></td>
                                        <td>
                                            <span class="badge-status status-<?= $booking['status'] ?>"><?= $booking['status'] ?></span>
                                        </td>
                                        <td class="text-end">
                                            <div class="d-flex gap-1 justify-content-end">
                                                <?php if ($booking['status'] === 'in_transit'): ?>
                                                    <a href="/farmer/track.php?id=<?= $booking['id'] ?>" class="btn btn-outline-primary btn-sm"><i class="fa-solid fa-map-location-dot"></i></a>
                                                <?php endif; ?>
                                                <a href="/farmer/receipt.php?id=<?= $booking['id'] ?>" class="btn btn-secondary btn-sm" target="_blank"><i class="fa-solid fa-file-invoice-dollar"></i></a>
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

<script>
    function filterTable() {
        const query = document.getElementById('searchInput').value.toLowerCase();
        const status = document.getElementById('statusFilter').value;
        const rows = document.querySelectorAll('.booking-row');
        
        rows.forEach(row => {
            const cropText = row.querySelector('.crop-col').textContent.toLowerCase();
            const routeText = row.querySelector('.route-col').textContent.toLowerCase();
            const rowStatus = row.getAttribute('data-status');
            
            const matchesQuery = cropText.includes(query) || routeText.includes(query);
            const matchesStatus = status === "" || rowStatus === status;
            
            if (matchesQuery && matchesStatus) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
