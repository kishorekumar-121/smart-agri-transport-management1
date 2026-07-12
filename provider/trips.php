<?php
// C:\Users\kisho\.gemini\antigravity\scratch\smart-agri-transport\provider\trips.php

require_once __DIR__ . '/../includes/auth.php';
$provider_user = require_role('provider');
$provider_profile = $provider_user['profile'];

global $conn, $is_mocked;
$provider_id = $provider_profile['id'];

$success_msg = "";
$error_msg = "";

// Handle trip status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $booking_id = intval($_POST['booking_id'] ?? 0);
    $action = $_POST['action'];
    
    if ($booking_id > 0) {
        if (!$is_mocked) {
            try {
                $conn->beginTransaction();
                
                if ($action === 'start_transit') {
                    // Update booking status
                    $stmt = $conn->prepare("UPDATE bookings SET status = 'in_transit' WHERE id = ?");
                    $stmt->execute([$booking_id]);
                    
                    // Update delivery status
                    $d_stmt = $conn->prepare("UPDATE deliveries SET status = 'active', pickup_time = NOW() WHERE booking_id = ?");
                    $d_stmt->execute([$booking_id]);
                    
                    // Add initial tracking coordinate based on pickup region
                    // Bathinda: 30.2110, 74.9454. Nagpur: 21.1458, 79.0882. Coorg: 12.4244, 75.7382.
                    $track_stmt = $conn->prepare("INSERT INTO tracking (booking_id, latitude, longitude) VALUES (?, 21.1458, 79.0882)");
                    $track_stmt->execute([$booking_id]);
                    
                    $success_msg = "Trip marked as In Transit. GPS simulation activated!";
                } elseif ($action === 'complete_delivery') {
                    // Fetch booking to get vehicle ID
                    $b_check = $conn->prepare("SELECT vehicle_id FROM bookings WHERE id = ?");
                    $b_check->execute([$booking_id]);
                    $b_data = $b_check->fetch();
                    $vehicle_id = $b_data['vehicle_id'] ?? null;
                    
                    // Update booking status
                    $stmt = $conn->prepare("UPDATE bookings SET status = 'delivered' WHERE id = ?");
                    $stmt->execute([$booking_id]);
                    
                    // Update delivery status
                    $d_stmt = $conn->prepare("UPDATE deliveries SET status = 'completed', delivery_time = NOW() WHERE booking_id = ?");
                    $d_stmt->execute([$booking_id]);
                    
                    // Update vehicle status back to active
                    if ($vehicle_id) {
                        $v_stmt = $conn->prepare("UPDATE vehicles SET status = 'active' WHERE id = ?");
                        $v_stmt->execute([$vehicle_id]);
                    }
                    
                    // Mark payment as paid
                    $p_stmt = $conn->prepare("UPDATE payments SET status = 'paid' WHERE booking_id = ?");
                    $p_stmt->execute([$booking_id]);
                    
                    $success_msg = "Delivery completed and payment processed successfully!";
                }
                
                $conn->commit();
            } catch (PDOException $e) {
                $conn->rollBack();
                $error_msg = "Database Error: " . $e->getMessage();
            }
        } else {
            // Mock session updates
            if (isset($_SESSION['mock_bookings'][$booking_id])) {
                $vehicle_id = $_SESSION['mock_bookings'][$booking_id]['vehicle_id'];
                
                if ($action === 'start_transit') {
                    $_SESSION['mock_bookings'][$booking_id]['status'] = 'in_transit';
                    
                    foreach ($_SESSION['mock_deliveries'] as &$d) {
                        if ($d['booking_id'] == $booking_id) {
                            $d['status'] = 'active';
                            $d['pickup_time'] = date('Y-m-d H:i:s');
                            break;
                        }
                    }
                    $success_msg = "Trip marked as In Transit. GPS simulation activated (Demo Mode)!";
                } elseif ($action === 'complete_delivery') {
                    $_SESSION['mock_bookings'][$booking_id]['status'] = 'delivered';
                    
                    foreach ($_SESSION['mock_deliveries'] as &$d) {
                        if ($d['booking_id'] == $booking_id) {
                            $d['status'] = 'completed';
                            $d['delivery_time'] = date('Y-m-d H:i:s');
                            break;
                        }
                    }
                    
                    if ($vehicle_id) {
                        $_SESSION['mock_vehicles'][$vehicle_id]['status'] = 'active';
                    }
                    
                    foreach ($_SESSION['mock_payments'] as &$p) {
                        if ($p['booking_id'] == $booking_id) {
                            $p['status'] = 'paid';
                            break;
                        }
                    }
                    
                    $success_msg = "Delivery completed and payment processed successfully (Demo Mode)!";
                }
            }
        }
    }
}

// Fetch assigned trips
$trips = [];
if (!$is_mocked) {
    try {
        $v_stmt = $conn->prepare("SELECT id FROM vehicles WHERE provider_id = ?");
        $v_stmt->execute([$provider_id]);
        $my_vehicle_ids = array_column($v_stmt->fetchAll(), 'id');
        
        if ($my_vehicle_ids) {
            $my_vehicle_ids_str = implode(',', $my_vehicle_ids);
            $stmt = $conn->prepare("SELECT b.*, v.model as vehicle_model, v.vehicle_number FROM bookings b JOIN vehicles v ON b.vehicle_id = v.id WHERE b.vehicle_id IN ($my_vehicle_ids_str) ORDER BY b.id DESC");
            $stmt->execute();
            $trips = $stmt->fetchAll();
        }
    } catch (PDOException $e) {
        error_log("Assigned trips lookup failed: " . $e->getMessage());
    }
} else {
    // Mock Fetch
    $my_vehicles = [];
    foreach ($_SESSION['mock_vehicles'] as $v) {
        if ($v['provider_id'] == $provider_id) {
            $my_vehicles[$v['id']] = $v;
        }
    }
    $my_vehicle_ids = array_keys($my_vehicles);
    
    foreach ($_SESSION['mock_bookings'] as $b) {
        if ($b['vehicle_id'] !== null && in_array($b['vehicle_id'], $my_vehicle_ids)) {
            $booking_data = $b;
            $booking_data['vehicle_model'] = $my_vehicles[$b['vehicle_id']]['model'];
            $booking_data['vehicle_number'] = $my_vehicles[$b['vehicle_id']]['vehicle_number'];
            $trips[] = $booking_data;
        }
    }
    usort($trips, function($a, $b) {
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
                    <i class="fa-solid fa-truck-front text-info display-6 mb-2"></i>
                    <h5 class="fw-bold mb-0"><?= htmlspecialchars($provider_profile['company_name']) ?></h5>
                    <span class="badge bg-info-subtle text-info small mt-1">Logistics Partner</span>
                </div>
                <div class="d-flex flex-column gap-1">
                    <a href="/provider/dashboard.php" class="sidebar-link"><i class="fa-solid fa-gauge"></i> Earnings Dashboard</a>
                    <a href="/provider/vehicles.php" class="sidebar-link"><i class="fa-solid fa-truck"></i> Vehicle Management</a>
                    <a href="/provider/trips.php" class="sidebar-link active"><i class="fa-solid fa-route"></i> Assigned Trips</a>
                    <a href="/logout.php" class="sidebar-link text-danger"><i class="fa-solid fa-right-from-bracket"></i> Sign Out</a>
                </div>
            </div>
        </div>

        <!-- Trips List Area -->
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="fw-bold text-primary mb-1">Assigned Trips</h2>
                    <p class="text-muted small">Update status codes and route updates for active delivery operations.</p>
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

            <div class="glass-card p-4">
                <h5 class="fw-bold text-primary mb-3"><i class="fa-solid fa-route me-2"></i>Dispatch Log</h5>
                
                <?php if (empty($trips)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="fa-solid fa-truck-ramp-box display-6 mb-3"></i>
                        <p class="fw-semibold">No assigned trips.</p>
                        <p class="small">Pending orders claimed from your homepage will appear here.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Trip Ref</th>
                                    <th>Vehicle</th>
                                    <th>Cargo</th>
                                    <th>Locations</th>
                                    <th>Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($trips as $trip): ?>
                                    <tr>
                                        <td><strong>#<?= $trip['id'] ?></strong></td>
                                        <td>
                                            <span class="badge bg-secondary"><?= htmlspecialchars($trip['vehicle_number']) ?></span><br>
                                            <small class="text-muted"><?= htmlspecialchars($trip['vehicle_model']) ?></small>
                                        </td>
                                        <td>
                                            <span class="fw-semibold"><?= htmlspecialchars($trip['crop_type']) ?></span><br>
                                            <small class="text-muted"><?= htmlspecialchars($trip['crop_weight']) ?> Tons</small>
                                        </td>
                                        <td>
                                            <small class="text-muted">From:</small> <?= htmlspecialchars($trip['pickup_location']) ?><br>
                                            <small class="text-muted">To:</small> <?= htmlspecialchars($trip['delivery_location']) ?>
                                        </td>
                                        <td>
                                            <span class="badge-status status-<?= $trip['status'] ?>"><?= $trip['status'] ?></span>
                                        </td>
                                        <td class="text-end">
                                            <?php if ($trip['status'] === 'allocated'): ?>
                                                <form method="POST" action="" class="d-inline-block">
                                                    <input type="hidden" name="booking_id" value="<?= $trip['id'] ?>">
                                                    <input type="hidden" name="action" value="start_transit">
                                                    <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-play me-1"></i>Start Transit</button>
                                                </form>
                                            <?php elseif ($trip['status'] === 'in_transit'): ?>
                                                <form method="POST" action="" class="d-inline-block">
                                                    <input type="hidden" name="booking_id" value="<?= $trip['id'] ?>">
                                                    <input type="hidden" name="action" value="complete_delivery">
                                                    <button type="submit" class="btn btn-success btn-sm"><i class="fa-solid fa-circle-check me-1"></i>Complete Delivery</button>
                                                </form>
                                            <?php else: ?>
                                                <span class="text-muted small fw-semibold"><i class="fa-solid fa-check-double text-success me-1"></i>Trip Completed</span>
                                            <?php endif; ?>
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
