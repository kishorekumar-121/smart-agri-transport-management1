<?php
// C:\Users\kisho\.gemini\antigravity\scratch\smart-agri-transport\admin\vehicles.php

require_once __DIR__ . '/../includes/auth.php';
$admin_user = require_role('admin');

global $is_mocked, $conn;

$success_msg = "";
$error_msg = "";

// Handle vehicle status toggles
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_maintenance') {
    $v_id = intval($_POST['vehicle_id'] ?? 0);
    $current_status = $_POST['status'];
    $new_status = $current_status === 'maintenance' ? 'active' : 'maintenance';
    
    if ($v_id > 0) {
        if (!$is_mocked) {
            try {
                $stmt = $conn->prepare("UPDATE vehicles SET status = ? WHERE id = ?");
                $stmt->execute([$new_status, $v_id]);
                $success_msg = "Vehicle status updated successfully!";
            } catch (PDOException $e) {
                $error_msg = "Database Error: " . $e->getMessage();
            }
        } else {
            if (isset($_SESSION['mock_vehicles'][$v_id])) {
                $_SESSION['mock_vehicles'][$v_id]['status'] = $new_status;
                $success_msg = "Vehicle status updated successfully (Demo Mode)!";
            }
        }
    }
}

// Fetch all vehicles
$vehicles = [];
if (!$is_mocked) {
    try {
        $stmt = $conn->query("SELECT v.*, p.company_name FROM vehicles v JOIN transport_providers p ON v.provider_id = p.id ORDER BY v.id DESC");
        $vehicles = $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Admin fleet lookup failed: " . $e->getMessage());
    }
} else {
    foreach ($_SESSION['mock_vehicles'] as $v) {
        $provider = $_SESSION['mock_providers'][$v['provider_id']];
        $v_data = $v;
        $v_data['company_name'] = $provider['company_name'];
        $vehicles[] = $v_data;
    }
    usort($vehicles, function($a, $b) {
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
                    <a href="/admin/vehicles.php" class="sidebar-link active"><i class="fa-solid fa-truck"></i> Manage Fleet</a>
                    <a href="/admin/bookings.php" class="sidebar-link"><i class="fa-solid fa-calendar-check"></i> Bookings Queue</a>
                    <a href="/admin/payments.php" class="sidebar-link"><i class="fa-solid fa-wallet"></i> Payments Log</a>
                    <a href="/admin/reports.php" class="sidebar-link"><i class="fa-solid fa-chart-pie"></i> Reports Center</a>
                    <a href="/admin/settings.php" class="sidebar-link"><i class="fa-solid fa-gears"></i> Platform Settings</a>
                    <a href="/logout.php" class="sidebar-link text-danger"><i class="fa-solid fa-right-from-bracket"></i> Sign Out</a>
                </div>
            </div>
        </div>

        <!-- Fleet management Area -->
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="fw-bold text-primary mb-1">Global Vehicle Fleet</h2>
                    <p class="text-muted small">Monitor active transit logistics assets and vehicle status states.</p>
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
                <h5 class="fw-bold text-primary mb-3"><i class="fa-solid fa-truck me-2"></i>Global Fleet Records</h5>
                
                <div class="table-responsive">
                    <table class="table table-hover small">
                        <thead>
                            <tr>
                                <th>Vehicle ID</th>
                                <th>Plate Number</th>
                                <th>Logistics Partner</th>
                                <th>Model Details</th>
                                <th>Vehicle Class</th>
                                <th>Capacity (Tons)</th>
                                <th>Current Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($vehicles as $v): ?>
                                <tr>
                                    <td><strong>#<?= $v['id'] ?></strong></td>
                                    <td><span class="badge bg-secondary"><?= htmlspecialchars($v['vehicle_number']) ?></span></td>
                                    <td><span class="fw-semibold"><?= htmlspecialchars($v['company_name']) ?></span></td>
                                    <td><?= htmlspecialchars($v['model']) ?></td>
                                    <td><span class="text-uppercase text-info fw-semibold"><?= htmlspecialchars($v['type']) ?></span></td>
                                    <td><?= htmlspecialchars($v['capacity_tons']) ?> Tons</td>
                                    <td>
                                        <?php if ($v['status'] === 'active'): ?>
                                            <span class="badge bg-success-subtle text-success border border-success">Active</span>
                                        <?php elseif ($v['status'] === 'in_use'): ?>
                                            <span class="badge bg-primary-subtle text-primary border border-primary">In Use</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning-subtle text-warning border border-warning">Maintenance</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <?php if ($v['status'] !== 'in_use'): ?>
                                            <form method="POST" action="" class="d-inline-block">
                                                <input type="hidden" name="action" value="toggle_maintenance">
                                                <input type="hidden" name="vehicle_id" value="<?= $v['id'] ?>">
                                                <input type="hidden" name="status" value="<?= $v['status'] ?>">
                                                <button type="submit" class="btn btn-outline-warning btn-sm py-1 px-2" style="font-size: 0.75rem;">
                                                    <i class="fa-solid fa-triangle-exclamation me-1"></i><?= $v['status'] === 'maintenance' ? 'Activate' : 'Maintenance' ?>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-muted small">No Actions (In Use)</span>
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

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
