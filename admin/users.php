<?php
// C:\Users\kisho\.gemini\antigravity\scratch\smart-agri-transport\admin\users.php

require_once __DIR__ . '/../includes/auth.php';
$admin_user = require_role('admin');

global $conn, $is_mocked;

$success_msg = "";
$error_msg = "";

// Handle user toggles
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_status') {
    $user_id = intval($_POST['user_id'] ?? 0);
    $new_status = $_POST['status'] === 'active' ? 'inactive' : 'active';
    
    if ($user_id > 1) { // Prevent toggling admin
        if (!$is_mocked) {
            try {
                $stmt = $conn->prepare("UPDATE users SET status = ? WHERE id = ?");
                $stmt->execute([$new_status, $user_id]);
                $success_msg = "User status updated successfully!";
            } catch (PDOException $e) {
                $error_msg = "Database Error: " . $e->getMessage();
            }
        } else {
            if (isset($_SESSION['mock_users'][$user_id])) {
                $_SESSION['mock_users'][$user_id]['status'] = $new_status;
                $success_msg = "User status updated successfully (Demo Mode)!";
            }
        }
    }
}

// Fetch users
$farmers = [];
$providers = [];

if (!$is_mocked) {
    try {
        $f_stmt = $conn->query("SELECT u.id, u.name, u.email, u.status, f.phone, f.address, f.farm_size FROM users u JOIN farmers f ON u.id = f.user_id ORDER BY u.id DESC");
        $farmers = $f_stmt->fetchAll();
        
        $p_stmt = $conn->query("SELECT u.id, u.name, u.email, u.status, p.company_name, p.phone, p.address, p.license_number, p.rating FROM users u JOIN transport_providers p ON u.id = p.user_id ORDER BY u.id DESC");
        $providers = $p_stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Admin users query failed: " . $e->getMessage());
    }
} else {
    foreach ($_SESSION['mock_farmers'] as $f) {
        $u = $_SESSION['mock_users'][$f['user_id']];
        $f_data = $f;
        $f_data['name'] = $u['name'];
        $f_data['email'] = $u['email'];
        $f_data['status'] = $u['status'];
        $farmers[] = $f_data;
    }
    foreach ($_SESSION['mock_providers'] as $p) {
        $u = $_SESSION['mock_users'][$p['user_id']];
        $p_data = $p;
        $p_data['name'] = $u['name'];
        $p_data['email'] = $u['email'];
        $p_data['status'] = $u['status'];
        $providers[] = $p_data;
    }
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
                    <a href="/admin/users.php" class="sidebar-link active"><i class="fa-solid fa-users"></i> Manage Users</a>
                    <a href="/admin/vehicles.php" class="sidebar-link"><i class="fa-solid fa-truck"></i> Manage Fleet</a>
                    <a href="/admin/bookings.php" class="sidebar-link"><i class="fa-solid fa-calendar-check"></i> Bookings Queue</a>
                    <a href="/admin/payments.php" class="sidebar-link"><i class="fa-solid fa-wallet"></i> Payments Log</a>
                    <a href="/admin/reports.php" class="sidebar-link"><i class="fa-solid fa-chart-pie"></i> Reports Center</a>
                    <a href="/admin/settings.php" class="sidebar-link"><i class="fa-solid fa-gears"></i> Platform Settings</a>
                    <a href="/logout.php" class="sidebar-link text-danger"><i class="fa-solid fa-right-from-bracket"></i> Sign Out</a>
                </div>
            </div>
        </div>

        <!-- Users management Area -->
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="fw-bold text-primary mb-1">User Directory</h2>
                    <p class="text-muted small">Moderate farmer profiles and commercial transport providers.</p>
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
                <!-- Tabs -->
                <ul class="nav nav-pills mb-4" id="usersTab" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active small" id="farmers-tab" data-bs-toggle="tab" data-bs-target="#farmers-pane" type="button" role="tab" aria-controls="farmers-pane" aria-selected="true"><i class="fa-solid fa-tractor me-2"></i>Registered Farmers</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link small" id="providers-tab" data-bs-toggle="tab" data-bs-target="#providers-pane" type="button" role="tab" aria-controls="providers-pane" aria-selected="false"><i class="fa-solid fa-truck-moving me-2"></i>Transport Partners</button>
                    </li>
                </ul>

                <div class="tab-content" id="usersTabContent">
                    <!-- Farmers Pane -->
                    <div class="tab-pane fade show active" id="farmers-pane" role="tabpanel" aria-labelledby="farmers-tab" tabindex="0">
                        <div class="table-responsive">
                            <table class="table table-hover small">
                                <thead>
                                    <tr>
                                        <th>User ID</th>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Phone</th>
                                        <th>Location</th>
                                        <th>Farm Size</th>
                                        <th>Status</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($farmers as $farmer): ?>
                                        <tr>
                                            <td><strong>#<?= $farmer['user_id'] ?></strong></td>
                                            <td><span class="fw-semibold"><?= htmlspecialchars($farmer['name']) ?></span></td>
                                            <td><?= htmlspecialchars($farmer['email']) ?></td>
                                            <td><?= htmlspecialchars($farmer['phone']) ?></td>
                                            <td><small class="text-muted"><?= htmlspecialchars($farmer['address']) ?></small></td>
                                            <td><?= htmlspecialchars($farmer['farm_size']) ?> Acres</td>
                                            <td>
                                                <span class="badge bg-<?= $farmer['status'] === 'active' ? 'success' : 'danger' ?>"><?= $farmer['status'] ?></span>
                                            </td>
                                            <td class="text-end">
                                                <form method="POST" action="" class="d-inline-block">
                                                    <input type="hidden" name="action" value="toggle_status">
                                                    <input type="hidden" name="user_id" value="<?= $farmer['user_id'] ?>">
                                                    <input type="hidden" name="status" value="<?= $farmer['status'] ?>">
                                                    <button type="submit" class="btn btn-outline-secondary btn-sm">
                                                        <i class="fa-solid fa-power-off me-1"></i>Toggle
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Providers Pane -->
                    <div class="tab-pane fade" id="providers-pane" role="tabpanel" aria-labelledby="providers-tab" tabindex="0">
                        <div class="table-responsive">
                            <table class="table table-hover small">
                                <thead>
                                    <tr>
                                        <th>User ID</th>
                                        <th>Company Name</th>
                                        <th>Contact Person</th>
                                        <th>Email</th>
                                        <th>License Number</th>
                                        <th>Rating</th>
                                        <th>Status</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($providers as $prov): ?>
                                        <tr>
                                            <td><strong>#<?= $prov['user_id'] ?></strong></td>
                                            <td><span class="fw-semibold"><?= htmlspecialchars($prov['company_name']) ?></span></td>
                                            <td><?= htmlspecialchars($prov['name']) ?><br><small class="text-muted"><?= htmlspecialchars($prov['phone']) ?></small></td>
                                            <td><?= htmlspecialchars($prov['email']) ?></td>
                                            <td><span class="badge bg-secondary"><?= htmlspecialchars($prov['license_number']) ?></span></td>
                                            <td><strong class="text-warning"><i class="fa-solid fa-star me-1"></i><?= $prov['rating'] ?></strong></td>
                                            <td>
                                                <span class="badge bg-<?= $prov['status'] === 'active' ? 'success' : 'danger' ?>"><?= $prov['status'] ?></span>
                                            </td>
                                            <td class="text-end">
                                                <form method="POST" action="" class="d-inline-block">
                                                    <input type="hidden" name="action" value="toggle_status">
                                                    <input type="hidden" name="user_id" value="<?= $prov['user_id'] ?>">
                                                    <input type="hidden" name="status" value="<?= $prov['status'] ?>">
                                                    <button type="submit" class="btn btn-outline-secondary btn-sm">
                                                        <i class="fa-solid fa-power-off me-1"></i>Toggle
                                                    </button>
                                                </form>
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
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
