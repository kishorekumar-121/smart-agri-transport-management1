<?php
// C:\Users\kisho\.gemini\antigravity\scratch\smart-agri-transport\admin\bookings.php

require_once __DIR__ . '/../includes/auth.php';
$admin_user = require_role('admin');

global $conn, $is_mocked;

$success_msg = "";
$error_msg = "";

// Handle manual allocation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'admin_allocate') {
    $booking_id = intval($_POST['booking_id'] ?? 0);
    $vehicle_id = intval($_POST['vehicle_id'] ?? 0);
    
    if ($booking_id > 0 && $vehicle_id > 0) {
        if (!$is_mocked) {
            try {
                $conn->beginTransaction();
                
                // Fetch provider company details
                $v_stmt = $conn->prepare("SELECT provider_id FROM vehicles WHERE id = ?");
                $v_stmt->execute([$vehicle_id]);
                $provider_id = $v_stmt->fetchColumn();
                
                // Update booking
                $stmt = $conn->prepare("UPDATE bookings SET vehicle_id = ?, status = 'allocated' WHERE id = ?");
                $stmt->execute([$vehicle_id, $booking_id]);
                
                // Update vehicle
                $v_up = $conn->prepare("UPDATE vehicles SET status = 'in_use' WHERE id = ?");
                $v_up->execute([$vehicle_id]);
                
                // Create delivery
                $d_stmt = $conn->prepare("INSERT INTO deliveries (booking_id, provider_id, status) VALUES (?, ?, 'pending')");
                $d_stmt->execute([$booking_id, $provider_id]);
                
                $conn->commit();
                $success_msg = "Vehicle allocated and trip assigned successfully!";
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
                
                $provider_id = $_SESSION['mock_vehicles'][$vehicle_id]['provider_id'];
                
                $delivery_id = max(array_keys($_SESSION['mock_deliveries'])) + 1;
                $_SESSION['mock_deliveries'][$delivery_id] = [
                    'id' => $delivery_id,
                    'booking_id' => $booking_id,
                    'provider_id' => $provider_id,
                    'status' => 'pending',
                    'pickup_time' => null,
                    'delivery_time' => null
                ];
                
                $success_msg = "Vehicle allocated and trip assigned successfully (Demo Mode)!";
            }
        }
    }
}

// Fetch all bookings
$bookings = [];
$active_vehicles = [];

if (!$is_mocked) {
    try {
        $stmt = $conn->query("SELECT b.*, u.name as farmer_name, f.phone, v.model as vehicle_model, v.vehicle_number FROM bookings b JOIN farmers f ON b.farmer_id = f.id JOIN users u ON f.user_id = u.id LEFT JOIN vehicles v ON b.vehicle_id = v.id ORDER BY b.id DESC");
        $bookings = $stmt->fetchAll();
        
        $v_stmt = $conn->query("SELECT v.*, tp.company_name FROM vehicles v JOIN transport_providers tp ON v.provider_id = tp.id WHERE v.status = 'active'");
        $active_vehicles = $v_stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Admin bookings lookup failed: " . $e->getMessage());
    }
} else {
    // Mock
    foreach ($_SESSION['mock_bookings'] as $b) {
        $farmer = $_SESSION['mock_farmers'][$b['farmer_id']];
        $user = $_SESSION['mock_users'][$farmer['user_id']];
        
        $b_data = $b;
        $b_data['farmer_name'] = $user['name'];
        $b_data['phone'] = $farmer['phone'];
        
        if ($b['vehicle_id']) {
            $v = $_SESSION['mock_vehicles'][$b['vehicle_id']];
            $b_data['vehicle_model'] = $v['model'];
            $b_data['vehicle_number'] = $v['vehicle_number'];
        } else {
            $b_data['vehicle_model'] = null;
            $b_data['vehicle_number'] = null;
        }
        $bookings[] = $b_data;
    }
    
    foreach ($_SESSION['mock_vehicles'] as $v) {
        if ($v['status'] === 'active') {
            $tp = $_SESSION['mock_providers'][$v['provider_id']];
            $v_data = $v;
            $v_data['company_name'] = $tp['company_name'];
            $active_vehicles[] = $v_data;
        }
    }
    
    usort($bookings, function($a, $b) {
        return $b['id'] - $a['id'];
    });
}
?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>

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
                    <a href="/admin/dashboard.php" class="sidebar-link"><i class="fa-solid fa-gauge"></i> Admin Dashboard</a>
                    <a href="/admin/users.php" class="sidebar-link"><i class="fa-solid fa-users"></i> Manage Users</a>
                    <a href="/admin/vehicles.php" class="sidebar-link"><i class="fa-solid fa-truck"></i> Manage Fleet</a>
                    <a href="/admin/bookings.php" class="sidebar-link active"><i class="fa-solid fa-calendar-check"></i> Bookings Queue</a>
                    <a href="/admin/payments.php" class="sidebar-link"><i class="fa-solid fa-wallet"></i> Payments Log</a>
                    <a href="/admin/reports.php" class="sidebar-link"><i class="fa-solid fa-chart-pie"></i> Reports Center</a>
                    <a href="/admin/settings.php" class="sidebar-link"><i class="fa-solid fa-gears"></i> Platform Settings</a>
                    <a href="/logout.php" class="sidebar-link text-danger"><i class="fa-solid fa-right-from-bracket"></i> Sign Out</a>
                </div>
            </div>
        </div>

        <!-- Bookings queue management Area -->
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="fw-bold text-primary mb-1">Bookings Queue</h2>
                    <p class="text-muted small">Overview agricultural dispatch pipelines and claim manual vehicle allocations.</p>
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

            <div class="glass-card p-4">
                <h5 class="fw-bold text-primary mb-3"><i class="fa-solid fa-calendar-days me-2"></i>Platform Booking Pipeline</h5>
                
                <div class="table-responsive">
                    <table class="table table-hover small">
                        <thead>
                            <tr>
                                <th>Ref</th>
                                <th>Farmer details</th>
                                <th>Cargo details</th>
                                <th>Route</th>
                                <th>Price</th>
                                <th>Allocated Truck</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bookings as $b): ?>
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
                                    <td>
                                        <?php if ($b['vehicle_id']): ?>
                                            <span class="badge bg-secondary mb-1"><?= htmlspecialchars($b['vehicle_number']) ?></span><br>
                                            <small class="text-muted" style="font-size: 0.65rem;"><?= htmlspecialchars($b['vehicle_model']) ?></small>
                                        <?php else: ?>
                                            <span class="text-danger small fw-semibold"><i class="fa-solid fa-triangle-exclamation me-1"></i>Awaiting Allocation</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge-status status-<?= $b['status'] ?>"><?= $b['status'] ?></span>
                                    </td>
                                    <td class="text-end">
                                        <?php if ($b['status'] === 'pending'): ?>
                                            <button type="button" class="btn btn-primary btn-sm py-1 px-2" style="font-size: 0.75rem;" data-bs-toggle="modal" data-bs-target="#adminAllocateModal-<?= $b['id'] ?>"><i class="fa-solid fa-circle-check me-1"></i>Allocate</button>
                                        <?php else: ?>
                                            <span class="text-muted small">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Admin Allocation Modals Container (Placed outside main layout elements to prevent browser UI freezing) -->
<?php foreach ($bookings as $b): ?>
    <?php if ($b['status'] === 'pending'): ?>
        <div class="modal fade" id="adminAllocateModal-<?= $b['id'] ?>" tabindex="-1" aria-labelledby="adminAllocateModalLabel-<?= $b['id'] ?>" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content glass-card bg-white p-3">
                    <div class="modal-header border-0">
                        <h5 class="modal-title fw-bold text-primary" id="adminAllocateModalLabel-<?= $b['id'] ?>"><i class="fa-solid fa-truck-moving me-2"></i>Allocate Global Vehicle</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form method="POST" action="">
                        <div class="modal-body border-0 text-start">
                            <input type="hidden" name="action" value="admin_allocate">
                            <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                            
                            <p class="small text-muted mb-3">Choose an active logistics vehicle from registered transport companies:</p>
                            
                            <div class="mb-3">
                                <label for="vehicle_id" class="form-label small fw-semibold">Choose Vehicle</label>
                                <select class="form-select form-select-sm" name="vehicle_id" required>
                                    <option value="">-- Choose Active Vehicle --</option>
                                    <?php foreach ($active_vehicles as $v): ?>
                                        <option value="<?= $v['id'] ?>"><?= htmlspecialchars($v['company_name']) ?> - <?= htmlspecialchars($v['model']) ?> (No: <?= htmlspecialchars($v['vehicle_number']) ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="modal-footer border-0 p-0 d-flex gap-2">
                            <button type="button" class="btn btn-secondary btn-sm flex-grow-1" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Confirm Allocation</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>
<?php endforeach; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
