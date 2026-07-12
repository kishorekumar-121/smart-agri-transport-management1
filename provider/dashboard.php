<?php
// C:\Users\kisho\.gemini\antigravity\scratch\smart-agri-transport\provider\dashboard.php

require_once __DIR__ . '/../includes/auth.php';
$provider_user = require_role('provider');
$provider_profile = $provider_user['profile'];

global $conn, $is_mocked;
$provider_id = $provider_profile['id'];

$pending_bookings = [];
$assigned_trips = [];
$total_earnings = 0.00;
$trips_completed = 0;
$vehicles_count = 0;

// Actions (Accepting booking)
$success_msg = "";
$error_msg = "";

if (isset($_POST['action']) && $_POST['action'] === 'allocate') {
    $booking_id = intval($_POST['booking_id'] ?? 0);
    $vehicle_id = intval($_POST['vehicle_id'] ?? 0);
    
    if ($booking_id > 0 && $vehicle_id > 0) {
        if (!$is_mocked) {
            try {
                $conn->beginTransaction();
                
                // Update booking
                $stmt = $conn->prepare("UPDATE bookings SET vehicle_id = ?, status = 'allocated' WHERE id = ?");
                $stmt->execute([$vehicle_id, $booking_id]);
                
                // Update vehicle
                $v_stmt = $conn->prepare("UPDATE vehicles SET status = 'in_use' WHERE id = ?");
                $v_stmt->execute([$vehicle_id]);
                
                // Create delivery
                $d_stmt = $conn->prepare("INSERT INTO deliveries (booking_id, provider_id, status) VALUES (?, ?, 'pending')");
                $d_stmt->execute([$booking_id, $provider_id]);
                
                $conn->commit();
                $success_msg = "Booking claimed and vehicle allocated successfully!";
            } catch (PDOException $e) {
                $conn->rollBack();
                $error_msg = "Database Error: " . $e->getMessage();
            }
        } else {
            // Mock transaction
            if (isset($_SESSION['mock_bookings'][$booking_id])) {
                $_SESSION['mock_bookings'][$booking_id]['vehicle_id'] = $vehicle_id;
                $_SESSION['mock_bookings'][$booking_id]['status'] = 'allocated';
                
                $_SESSION['mock_vehicles'][$vehicle_id]['status'] = 'in_use';
                
                $delivery_id = max(array_keys($_SESSION['mock_deliveries'])) + 1;
                $_SESSION['mock_deliveries'][$delivery_id] = [
                    'id' => $delivery_id,
                    'booking_id' => $booking_id,
                    'provider_id' => $provider_id,
                    'status' => 'pending',
                    'pickup_time' => null,
                    'delivery_time' => null
                ];
                
                $success_msg = "Booking claimed and vehicle allocated successfully (Demo Mode)!";
            }
        }
    }
}

// Fetch Data
if (!$is_mocked) {
    try {
        // Fetch provider vehicles
        $v_stmt = $conn->prepare("SELECT * FROM vehicles WHERE provider_id = ?");
        $v_stmt->execute([$provider_id]);
        $my_vehicles = $v_stmt->fetchAll();
        $vehicles_count = count($my_vehicles);
        
        $my_vehicle_ids = array_column($my_vehicles, 'id');
        $my_vehicle_ids_str = implode(',', $my_vehicle_ids ?: [0]);
        
        // Fetch open/pending bookings
        $stmt = $conn->prepare("SELECT * FROM bookings WHERE status = 'pending' ORDER BY id DESC");
        $stmt->execute();
        $pending_bookings = $stmt->fetchAll();
        
        // Fetch assigned trips
        if ($my_vehicle_ids) {
            $t_stmt = $conn->prepare("SELECT * FROM bookings WHERE vehicle_id IN ($my_vehicle_ids_str) ORDER BY id DESC");
            $t_stmt->execute();
            $assigned_trips = $t_stmt->fetchAll();
        }
        
        // Compute Earnings
        foreach ($assigned_trips as $t) {
            if ($t['status'] === 'delivered') {
                $trips_completed++;
                // 90% payout (10% commission fee)
                $total_earnings += ($t['price'] * 0.90);
            }
        }
    } catch (PDOException $e) {
        error_log("Provider query error: " . $e->getMessage());
    }
} else {
    // Mock Fetch Data
    $my_vehicles = [];
    foreach ($_SESSION['mock_vehicles'] as $v) {
        if ($v['provider_id'] == $provider_id) {
            $my_vehicles[] = $v;
        }
    }
    $vehicles_count = count($my_vehicles);
    $my_vehicle_ids = array_column($my_vehicles, 'id');
    
    // Open requests
    foreach ($_SESSION['mock_bookings'] as $b) {
        if ($b['status'] === 'pending') {
            $pending_bookings[] = $b;
        }
        if ($b['vehicle_id'] !== null && in_array($b['vehicle_id'], $my_vehicle_ids)) {
            $assigned_trips[] = $b;
            if ($b['status'] === 'delivered') {
                $trips_completed++;
                $total_earnings += ($b['price'] * 0.90);
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="row g-4">
        <!-- Sidebar Navigation Dashboard -->
        <div class="col-lg-3">
            <div class="glass-card p-3 h-100">
                <div class="text-center py-3 border-bottom mb-3">
                    <i class="fa-solid fa-truck-front text-info display-6 mb-2"></i>
                    <h5 class="fw-bold mb-0"><?= htmlspecialchars($provider_profile['company_name']) ?></h5>
                    <span class="badge bg-info-subtle text-info small mt-1">Logistics Partner</span>
                </div>
                <div class="d-flex flex-column gap-1">
                    <a href="/provider/dashboard.php" class="sidebar-link active"><i class="fa-solid fa-gauge"></i> Earnings Dashboard</a>
                    <a href="/provider/vehicles.php" class="sidebar-link"><i class="fa-solid fa-truck"></i> Vehicle Management</a>
                    <a href="/provider/trips.php" class="sidebar-link"><i class="fa-solid fa-route"></i> Assigned Trips</a>
                    <a href="/logout.php" class="sidebar-link text-danger"><i class="fa-solid fa-right-from-bracket"></i> Sign Out</a>
                </div>
            </div>
        </div>

        <!-- Provider Dashboard Area -->
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="fw-bold text-primary mb-1">Partner Dashboard</h2>
                    <p class="text-muted small">Manage freight operations, vehicle tracking telemetry, and invoice earnings.</p>
                </div>
            </div>

            <?php if ($success_msg): ?>
                <script>
                    document.addEventListener('DOMContentLoaded', () => {
                        showToast("<?= $success_msg ?>", "success");
                    });
                </script>
                <div class="alert alert-success border-0 shadow-sm mb-4"><i class="fa-solid fa-circle-check me-2"></i><?= htmlspecialchars($success_msg) ?></div>
            <?php endif; ?>
            
            <?php if ($error_msg): ?>
                <script>
                    document.addEventListener('DOMContentLoaded', () => {
                        showToast("<?= $error_msg ?>", "error");
                    });
                </script>
                <div class="alert alert-danger border-0 shadow-sm mb-4"><i class="fa-solid fa-triangle-exclamation me-2"></i><?= htmlspecialchars($error_msg) ?></div>
            <?php endif; ?>

            <!-- Stats grid -->
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="stats-card">
                        <div>
                            <p class="text-muted small mb-1">Partner Net Earnings</p>
                            <h3 class="fw-bold text-success mb-0">₹<?= number_format($total_earnings, 2) ?></h3>
                        </div>
                        <div class="stats-icon green">
                            <i class="fa-solid fa-sack-dollar"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stats-card">
                        <div>
                            <p class="text-muted small mb-1">Completed Deliveries</p>
                            <h3 class="fw-bold text-primary mb-0"><?= $trips_completed ?></h3>
                        </div>
                        <div class="stats-icon blue">
                            <i class="fa-solid fa-boxes-stacked"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stats-card">
                        <div>
                            <p class="text-muted small mb-1">Fleet Vehicles</p>
                            <h3 class="fw-bold text-primary mb-0"><?= $vehicles_count ?></h3>
                        </div>
                        <div class="stats-icon orange">
                            <i class="fa-solid fa-truck-moving"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Claim request section -->
            <div class="glass-card p-4 mb-4">
                <h5 class="fw-bold text-primary mb-3"><i class="fa-solid fa-file-invoice-dollar me-2"></i>Open Transport Requests</h5>
                
                <?php if (empty($pending_bookings)): ?>
                    <div class="text-center py-4 text-muted">
                        <i class="fa-solid fa-cloud-sun fs-2 mb-2"></i>
                        <p class="mb-0 small">No open farmer requests awaiting logistics matching.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Ref</th>
                                    <th>Cargo</th>
                                    <th>Locations</th>
                                    <th>Est. Payout (90%)</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pending_bookings as $booking): ?>
                                    <tr>
                                        <td><strong>#<?= $booking['id'] ?></strong></td>
                                        <td>
                                            <span class="fw-semibold"><?= htmlspecialchars($booking['crop_type']) ?></span><br>
                                            <small class="text-muted"><?= htmlspecialchars($booking['crop_weight']) ?> Tons</small>
                                        </td>
                                        <td>
                                            <small class="text-muted">From:</small> <?= htmlspecialchars($booking['pickup_location']) ?><br>
                                            <small class="text-muted">To:</small> <?= htmlspecialchars($booking['delivery_location']) ?>
                                        </td>
                                        <td><span class="text-success fw-bold">₹<?= number_format($booking['price'] * 0.90, 2) ?></span></td>
                                        <td class="text-end">
                                            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#allocateModal-<?= $booking['id'] ?>"><i class="fa-solid fa-circle-check me-1"></i>Accept &amp; Claim</button>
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

<!-- Provider Allocation Modals Container (Placed outside main layout elements to prevent browser UI freezing) -->
<?php if (!empty($pending_bookings)): ?>
    <?php foreach ($pending_bookings as $booking): ?>
        <div class="modal fade" id="allocateModal-<?= $booking['id'] ?>" tabindex="-1" aria-labelledby="allocateModalLabel-<?= $booking['id'] ?>" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content glass-card bg-white p-3">
                    <div class="modal-header border-0">
                        <h5 class="modal-title fw-bold text-primary" id="allocateModalLabel-<?= $booking['id'] ?>"><i class="fa-solid fa-truck-moving me-2"></i>Allocate Fleet Vehicle</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form method="POST" action="">
                        <div class="modal-body border-0">
                            <input type="hidden" name="action" value="allocate">
                            <input type="hidden" name="booking_id" value="<?= $booking['id'] ?>">
                            
                            <p class="small text-muted mb-3">Select one of your active vehicles to dispatch for this crop transport request:</p>
                            
                            <div class="mb-3 text-start">
                                <label for="vehicle_id" class="form-label small fw-semibold">Choose Vehicle</label>
                                <select class="form-select form-select-sm" name="vehicle_id" required>
                                    <option value="">-- Choose Active Vehicle --</option>
                                    <?php foreach ($my_vehicles as $v): ?>
                                        <?php if ($v['status'] === 'active'): ?>
                                            <option value="<?= $v['id'] ?>"><?= htmlspecialchars($v['model']) ?> (No: <?= htmlspecialchars($v['vehicle_number']) ?> - Cap: <?= $v['capacity_tons'] ?>T)</option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="modal-footer border-0 p-0 d-flex gap-2">
                            <button type="button" class="btn btn-secondary btn-sm flex-grow-1" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Confirm Dispatch</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
