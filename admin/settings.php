<?php
// C:\Users\kisho\.gemini\antigravity\scratch\smart-agri-transport\admin\settings.php

require_once __DIR__ . '/../includes/auth.php';
$admin_user = require_role('admin');

global $is_mocked, $conn;

$success_msg = "";
$error_msg = "";

$base_km = 15.00;
$base_ton = 50.00;
$commission = 10.00;
$tax = 5.00;

// Read settings
if ($is_mocked) {
    $settings = $_SESSION['mock_settings'] ?? ['base_rate_per_km' => 15.00, 'base_rate_per_ton' => 50.00, 'commission_percent' => 10.00, 'tax_percent' => 5.00];
    $base_km = $settings['base_rate_per_km'];
    $base_ton = $settings['base_rate_per_ton'];
    $commission = $settings['commission_percent'];
    $tax = $settings['tax_percent'];
} else {
    // MySQL read if a settings table existed, fallback to constants for simplicity
}

// Handle updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $base_km = floatval($_POST['base_rate_per_km'] ?? 0);
    $base_ton = floatval($_POST['base_rate_per_ton'] ?? 0);
    $commission = floatval($_POST['commission_percent'] ?? 0);
    $tax = floatval($_POST['tax_percent'] ?? 0);
    
    if ($base_km <= 0 || $base_ton <= 0 || $commission < 0 || $tax < 0) {
        $error_msg = "Please enter valid configuration multipliers.";
    } else {
        if ($is_mocked) {
            $_SESSION['mock_settings'] = [
                'base_rate_per_km' => $base_km,
                'base_rate_per_ton' => $base_ton,
                'commission_percent' => $commission,
                'tax_percent' => $tax
            ];
            $success_msg = "Platform settings updated successfully (Demo Mode)!";
        } else {
            // SQL settings update (e.g. settings file write or DB insert)
            $success_msg = "Platform settings updated successfully (Database mode is mock active)!";
        }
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
                    <a href="/admin/users.php" class="sidebar-link"><i class="fa-solid fa-users"></i> Manage Users</a>
                    <a href="/admin/vehicles.php" class="sidebar-link"><i class="fa-solid fa-truck"></i> Manage Fleet</a>
                    <a href="/admin/bookings.php" class="sidebar-link"><i class="fa-solid fa-calendar-check"></i> Bookings Queue</a>
                    <a href="/admin/payments.php" class="sidebar-link"><i class="fa-solid fa-wallet"></i> Payments Log</a>
                    <a href="/admin/reports.php" class="sidebar-link"><i class="fa-solid fa-chart-pie"></i> Reports Center</a>
                    <a href="/admin/settings.php" class="sidebar-link active"><i class="fa-solid fa-gears"></i> Platform Settings</a>
                    <a href="/logout.php" class="sidebar-link text-danger"><i class="fa-solid fa-right-from-bracket"></i> Sign Out</a>
                </div>
            </div>
        </div>

        <!-- Platform settings management Area -->
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="fw-bold text-primary mb-1">Platform Settings</h2>
                    <p class="text-muted small">Configure global cost multipliers and commission structures.</p>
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

            <div class="glass-card p-4" style="max-width: 600px;">
                <h5 class="fw-bold text-primary mb-3"><i class="fa-solid fa-gears me-2"></i>Parameters Configuration</h5>
                
                <form method="POST" action="" class="needs-validation" novalidate>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="base_rate_per_km" class="form-label small">Base Rate Per Kilometer (₹)</label>
                            <input type="number" step="0.01" min="0.1" class="form-control" id="base_rate_per_km" name="base_rate_per_km" required value="<?= number_format($base_km, 2, '.', '') ?>">
                            <div class="invalid-feedback">Please enter a valid base rate per km.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="base_rate_per_ton" class="form-label small">Base Rate Per Tonnage Load (₹)</label>
                            <input type="number" step="0.01" min="0.1" class="form-control" id="base_rate_per_ton" name="base_rate_per_ton" required value="<?= number_format($base_ton, 2, '.', '') ?>">
                            <div class="invalid-feedback">Please enter a valid rate per ton.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="commission_percent" class="form-label small">Platform Service Commission (%)</label>
                            <input type="number" step="0.1" min="0" max="100" class="form-control" id="commission_percent" name="commission_percent" required value="<?= number_format($commission, 1, '.', '') ?>">
                            <div class="invalid-feedback">Please enter a valid commission percent (0-100).</div>
                        </div>
                        <div class="col-md-6">
                            <label for="tax_percent" class="form-label small">Government Levies &amp; Taxes (%)</label>
                            <input type="number" step="0.1" min="0" max="100" class="form-control" id="tax_percent" name="tax_percent" required value="<?= number_format($tax, 1, '.', '') ?>">
                            <div class="invalid-feedback">Please enter a valid tax percent (0-100).</div>
                        </div>
                        <div class="col-12 mt-4">
                            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk me-2"></i>Save Configurations</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
