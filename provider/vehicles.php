<?php
// C:\Users\kisho\.gemini\antigravity\scratch\smart-agri-transport\provider\vehicles.php

require_once __DIR__ . '/../includes/auth.php';
$provider_user = require_role('provider');
$provider_profile = $provider_user['profile'];

global $conn, $is_mocked;
$provider_id = $provider_profile['id'];

$success_msg = "";
$error_msg = "";

// 1. Handle adding vehicle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_vehicle') {
    $vehicle_num = trim(strtoupper($_POST['vehicle_number'] ?? ''));
    $model = trim($_POST['model'] ?? '');
    $capacity = floatval($_POST['capacity_tons'] ?? 0);
    $type = trim($_POST['type'] ?? 'truck');
    
    if (empty($vehicle_num) || empty($model) || $capacity <= 0) {
        $error_msg = "Please fill in all vehicle parameters correctly.";
    } else {
        if (!$is_mocked) {
            try {
                // Check unique vehicle_number
                $check = $conn->prepare("SELECT id FROM vehicles WHERE vehicle_number = ?");
                $check->execute([$vehicle_num]);
                if ($check->fetch()) {
                    $error_msg = "A vehicle with this license plate is already registered.";
                } else {
                    $stmt = $conn->prepare("INSERT INTO vehicles (provider_id, vehicle_number, model, capacity_tons, type, status) VALUES (?, ?, ?, ?, ?, 'active')");
                    $stmt->execute([$provider_id, $vehicle_num, $model, $capacity, $type]);
                    $success_msg = "Vehicle successfully added to your fleet!";
                }
            } catch (PDOException $e) {
                $error_msg = "Database Error: " . $e->getMessage();
            }
        } else {
            // Mock Insert
            $exists = false;
            foreach ($_SESSION['mock_vehicles'] as $v) {
                if ($v['vehicle_number'] === $vehicle_num) {
                    $exists = true;
                    break;
                }
            }
            
            if ($exists) {
                $error_msg = "A vehicle with this license plate is already registered.";
            } else {
                $v_id = max(array_keys($_SESSION['mock_vehicles'])) + 1;
                $_SESSION['mock_vehicles'][$v_id] = [
                    'id' => $v_id,
                    'provider_id' => $provider_id,
                    'vehicle_number' => $vehicle_num,
                    'model' => $model,
                    'capacity_tons' => $capacity,
                    'type' => $type,
                    'status' => 'active',
                    'current_location' => 'Main Hub'
                ];
                $success_msg = "Vehicle successfully added to your fleet (Demo Mode)!";
            }
        }
    }
}

// 2. Fetch fleet vehicles
$fleet = [];
if (!$is_mocked) {
    try {
        $stmt = $conn->prepare("SELECT * FROM vehicles WHERE provider_id = ? ORDER BY id DESC");
        $stmt->execute([$provider_id]);
        $fleet = $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Fleet lookup failed: " . $e->getMessage());
    }
} else {
    foreach ($_SESSION['mock_vehicles'] as $v) {
        if ($v['provider_id'] == $provider_id) {
            $fleet[] = $v;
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
                    <a href="/provider/dashboard.php" class="sidebar-link"><i class="fa-solid fa-gauge"></i> Earnings Dashboard</a>
                    <a href="/provider/vehicles.php" class="sidebar-link active"><i class="fa-solid fa-truck"></i> Vehicle Management</a>
                    <a href="/provider/trips.php" class="sidebar-link"><i class="fa-solid fa-route"></i> Assigned Trips</a>
                    <a href="/logout.php" class="sidebar-link text-danger"><i class="fa-solid fa-right-from-bracket"></i> Sign Out</a>
                </div>
            </div>
        </div>

        <!-- Vehicle Fleet Management Area -->
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="fw-bold text-primary mb-1">Fleet Vehicles</h2>
                    <p class="text-muted small">Register and inspect owned commercial transportation trucks.</p>
                </div>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addVehicleModal"><i class="fa-solid fa-plus me-2"></i>Add Fleet Vehicle</button>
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

            <!-- Fleet List -->
            <div class="glass-card p-4">
                <h5 class="fw-bold text-primary mb-3"><i class="fa-solid fa-rectangle-list me-2"></i>Vehicle Directory</h5>
                
                <?php if (empty($fleet)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="fa-solid fa-truck display-6 mb-3"></i>
                        <p class="fw-semibold">No vehicles registered yet.</p>
                        <p class="small">Click "Add Fleet Vehicle" above to register a truck.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Vehicle Plate No</th>
                                    <th>Model description</th>
                                    <th>Class / Type</th>
                                    <th>Tonnage Capacity</th>
                                    <th>Current status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($fleet as $vehicle): ?>
                                    <tr>
                                        <td><strong>#<?= $vehicle['id'] ?></strong></td>
                                        <td><span class="badge bg-secondary"><?= htmlspecialchars($vehicle['vehicle_number']) ?></span></td>
                                        <td><span class="fw-semibold"><?= htmlspecialchars($vehicle['model']) ?></span></td>
                                        <td><span class="text-uppercase text-info fw-semibold"><?= htmlspecialchars($vehicle['type']) ?></span></td>
                                        <td><?= htmlspecialchars($vehicle['capacity_tons']) ?> Tons</td>
                                        <td>
                                            <?php if ($vehicle['status'] === 'active'): ?>
                                                <span class="badge bg-success-subtle text-success border border-success px-2 py-1">Active (Available)</span>
                                            <?php elseif ($vehicle['status'] === 'in_use'): ?>
                                                <span class="badge bg-primary-subtle text-primary border border-primary px-2 py-1">In Use (Transit)</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning-subtle text-warning border border-warning px-2 py-1">Maintenance</span>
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

<!-- Add Vehicle Modal -->
<div class="modal fade" id="addVehicleModal" tabindex="-1" aria-labelledby="addVehicleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content glass-card bg-white p-3">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold text-primary" id="addVehicleModalLabel"><i class="fa-solid fa-truck-pickup me-2"></i>Add Fleet Vehicle</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="" class="needs-validation" novalidate>
                <div class="modal-body border-0">
                    <input type="hidden" name="action" value="add_vehicle">
                    
                    <div class="mb-3">
                        <label for="vehicle_number" class="form-label small">Vehicle Plate Number</label>
                        <input type="text" class="form-control form-control-sm" id="vehicle_number" name="vehicle_number" required placeholder="KA-25-F-4321">
                        <div class="invalid-feedback">Please enter the plate number.</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="model" class="form-label small">Model Description</label>
                        <input type="text" class="form-control form-control-sm" id="model" name="model" required placeholder="Tata LPT 1613 Truck">
                        <div class="invalid-feedback">Please enter the vehicle model.</div>
                    </div>
                    
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label for="capacity_tons" class="form-label small">Capacity (Tons)</label>
                            <input type="number" step="0.1" class="form-control form-control-sm" id="capacity_tons" name="capacity_tons" required placeholder="10.0">
                            <div class="invalid-feedback">Please enter load capacity.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="type" class="form-label small">Vehicle Class</label>
                            <select class="form-select form-select-sm" id="type" name="type" required>
                                <option value="truck">Standard Truck</option>
                                <option value="pickup">Light Pickup</option>
                                <option value="refrigerated">Refrigerated (Cold Chain)</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 p-0 d-flex gap-2">
                    <button type="button" class="btn btn-secondary btn-sm flex-grow-1" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm flex-grow-1">Add Vehicle</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
