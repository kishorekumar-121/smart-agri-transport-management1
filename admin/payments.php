<?php
// C:\Users\kisho\.gemini\antigravity\scratch\smart-agri-transport\admin\payments.php

require_once __DIR__ . '/../includes/auth.php';
$admin_user = require_role('admin');

global $conn, $is_mocked;

$payments = [];
if (!$is_mocked) {
    try {
        $stmt = $conn->query("SELECT p.*, b.crop_type, u.name as farmer_name FROM payments p JOIN bookings b ON p.booking_id = b.id JOIN farmers f ON b.farmer_id = f.id JOIN users u ON f.user_id = u.id ORDER BY p.id DESC");
        $payments = $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Admin payments query failed: " . $e->getMessage());
    }
} else {
    foreach ($_SESSION['mock_payments'] as $p) {
        $b = $_SESSION['mock_bookings'][$p['booking_id']];
        $farmer = $_SESSION['mock_farmers'][$b['farmer_id']];
        $user = $_SESSION['mock_users'][$farmer['user_id']];
        
        $p_data = $p;
        $p_data['crop_type'] = $b['crop_type'];
        $p_data['farmer_name'] = $user['name'];
        $payments[] = $p_data;
    }
    usort($payments, function($a, $b) {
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
                    <a href="/admin/bookings.php" class="sidebar-link"><i class="fa-solid fa-calendar-check"></i> Bookings Queue</a>
                    <a href="/admin/payments.php" class="sidebar-link active"><i class="fa-solid fa-wallet"></i> Payments Log</a>
                    <a href="/admin/reports.php" class="sidebar-link"><i class="fa-solid fa-chart-pie"></i> Reports Center</a>
                    <a href="/admin/settings.php" class="sidebar-link"><i class="fa-solid fa-gears"></i> Platform Settings</a>
                    <a href="/logout.php" class="sidebar-link text-danger"><i class="fa-solid fa-right-from-bracket"></i> Sign Out</a>
                </div>
            </div>
        </div>

        <!-- Payments logs Area -->
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="fw-bold text-primary mb-1">Financial Transactions</h2>
                    <p class="text-muted small">Verify booking payments, invoice audits, and transport partner payouts.</p>
                </div>
            </div>

            <div class="glass-card p-4">
                <h5 class="fw-bold text-primary mb-3"><i class="fa-solid fa-indian-rupee-sign me-2"></i>Global Transaction Logs</h5>
                
                <div class="table-responsive">
                    <table class="table table-hover small">
                        <thead>
                            <tr>
                                <th>Transaction ID</th>
                                <th>Booking Ref</th>
                                <th>Farmer</th>
                                <th>Crop Details</th>
                                <th>Amount</th>
                                <th>Payment Method</th>
                                <th>Billing Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payments as $pay): ?>
                                <tr>
                                    <td><strong>#TXN-000<?= $pay['id'] ?></strong></td>
                                    <td><strong>#<?= $pay['booking_id'] ?></strong></td>
                                    <td><span class="fw-semibold"><?= htmlspecialchars($pay['farmer_name']) ?></span></td>
                                    <td><?= htmlspecialchars($pay['crop_type']) ?></td>
                                    <td><span class="text-success fw-bold">₹<?= number_format($pay['amount'], 2) ?></span></td>
                                    <td><?= htmlspecialchars($pay['payment_method']) ?></td>
                                    <td><small class="text-muted"><?= date('d M Y, h:i A', strtotime($pay['created_at'])) ?></small></td>
                                    <td>
                                        <span class="badge bg-<?= $pay['status'] === 'paid' ? 'success' : 'warning' ?>">
                                            <?= $pay['status'] ?>
                                        </span>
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
