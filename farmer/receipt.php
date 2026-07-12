<?php
// C:\Users\kisho\.gemini\antigravity\scratch\smart-agri-transport\farmer\receipt.php

require_once __DIR__ . '/../includes/auth.php';
$farmer_user = require_role('farmer');

$booking_id = intval($_GET['id'] ?? 0);
if ($booking_id <= 0) {
    echo "Invalid Booking ID.";
    exit;
}

global $conn, $is_mocked;
$booking = null;
$payment = null;

if (!$is_mocked) {
    try {
        $stmt = $conn->prepare("SELECT * FROM bookings WHERE id = ? AND farmer_id = ?");
        $stmt->execute([$booking_id, $farmer_user['profile']['id']]);
        $booking = $stmt->fetch();
        
        if ($booking) {
            $p_stmt = $conn->prepare("SELECT * FROM payments WHERE booking_id = ?");
            $p_stmt->execute([$booking_id]);
            $payment = $p_stmt->fetch();
        }
    } catch (PDOException $e) {
        error_log("Receipt database lookup failed: " . $e->getMessage());
    }
} else {
    if (isset($_SESSION['mock_bookings'][$booking_id])) {
        $b = $_SESSION['mock_bookings'][$booking_id];
        if ($b['farmer_id'] == $farmer_user['profile']['id']) {
            $booking = $b;
            foreach ($_SESSION['mock_payments'] as $p) {
                if ($p['booking_id'] == $booking_id) {
                    $payment = $p;
                    break;
                }
            }
        }
    }
}

if (!$booking) {
    echo "Receipt record not found.";
    exit;
}

// Compute breakdowns
$base_km_fee = 15.00 * $booking['distance_km'];
$weight_fee = 50.00 * $booking['crop_weight'];
$subtotal = $base_km_fee + $weight_fee;
$tax = $subtotal * 0.05; // 5% tax example
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transport Receipt #<?= $booking['id'] ?></title>
    <!-- Bootstrap 5 CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome 6 CDN -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #F1F5F9;
            font-family: 'Plus Jakarta Sans', sans-serif;
            padding: 40px 20px;
        }
        .receipt-card {
            background-color: #FFFFFF;
            max-width: 750px;
            margin: 0 auto;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
            border-top: 8px solid #1E5631;
        }
        .receipt-title {
            color: #1E5631;
            font-weight: 700;
        }
        .qr-placeholder {
            width: 100px;
            height: 100px;
            border: 2px solid #E2E8F0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            color: #94A3B8;
            border-radius: 8px;
        }
        .receipt-border {
            border-bottom: 2px dashed #E2E8F0;
        }
        /* Print rules */
        @media print {
            body {
                background-color: #FFFFFF;
                padding: 0;
            }
            .receipt-card {
                box-shadow: none;
                padding: 20px;
                border-top: 0;
            }
            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body>

    <div class="receipt-card">
        <!-- Header -->
        <div class="row align-items-center mb-4 pb-4 receipt-border">
            <div class="col-sm-7">
                <h3 class="receipt-title mb-1"><i class="fa-solid fa-truck-ramp-box me-2"></i>AgriTransport</h3>
                <p class="text-muted small mb-0">Smart Agri Transport Management System</p>
                <p class="text-muted small">Ludhiana Hub Office, Punjab, India</p>
            </div>
            <div class="col-sm-5 text-sm-end">
                <div class="d-inline-block text-center">
                    <div class="qr-placeholder mx-auto mb-2">
                        <i class="fa-solid fa-qrcode"></i>
                    </div>
                    <span class="small text-muted font-monospace">TRK-<?= $booking['id'] ?>-GEN</span>
                </div>
            </div>
        </div>

        <!-- Receipt Details -->
        <div class="row g-4 mb-4">
            <div class="col-md-6">
                <h6 class="fw-bold text-success mb-2"><i class="fa-solid fa-file-invoice me-1"></i>Receipt Information</h6>
                <table class="table table-sm table-borderless small mb-0">
                    <tr>
                        <td class="text-muted py-1" style="width: 120px;">Receipt ID:</td>
                        <td class="fw-semibold py-1">#REC-00<?= $booking['id'] ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted py-1">Booking Ref:</td>
                        <td class="fw-semibold py-1">#<?= $booking['id'] ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted py-1">Date Created:</td>
                        <td class="fw-semibold py-1"><?= date('d M Y, h:i A', strtotime($booking['created_at'])) ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted py-1">Payment:</td>
                        <td class="py-1">
                            <span class="badge bg-<?= ($payment && $payment['status'] === 'paid') ? 'success' : 'warning' ?>">
                                <?= ($payment && $payment['status'] === 'paid') ? 'PAID' : 'PENDING' ?>
                            </span>
                        </td>
                    </tr>
                </table>
            </div>

            <div class="col-md-6">
                <h6 class="fw-bold text-success mb-2"><i class="fa-solid fa-user me-1"></i>Farmer Information</h6>
                <p class="small fw-semibold mb-1"><?= htmlspecialchars($farmer_user['name']) ?></p>
                <p class="small text-muted mb-1"><i class="fa-solid fa-phone me-1 text-success"></i><?= htmlspecialchars($farmer_user['profile']['phone']) ?></p>
                <p class="small text-muted mb-0"><i class="fa-solid fa-location-dot me-1 text-success"></i><?= htmlspecialchars($booking['pickup_location']) ?></p>
            </div>
        </div>

        <!-- Cargo particulars -->
        <div class="table-responsive mb-4">
            <table class="table table-bordered small">
                <thead class="table-light">
                    <tr>
                        <th>Crop Details</th>
                        <th class="text-center">Weight (Tons)</th>
                        <th>Pickup &amp; Delivery Points</th>
                        <th class="text-end">Distance (km)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <strong class="text-primary"><?= htmlspecialchars($booking['crop_type']) ?></strong><br>
                            <span class="text-muted small">Bulk Agricultural Harvest</span>
                        </td>
                        <td class="text-center fw-semibold"><?= htmlspecialchars($booking['crop_weight']) ?> Tons</td>
                        <td>
                            <small class="text-muted">From:</small> <?= htmlspecialchars($booking['pickup_location']) ?><br>
                            <small class="text-muted">To:</small> <?= htmlspecialchars($booking['delivery_location']) ?>
                        </td>
                        <td class="text-end fw-semibold"><?= htmlspecialchars($booking['distance_km']) ?> km</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Price Details -->
        <div class="row justify-content-end mb-4">
            <div class="col-md-5">
                <table class="table table-sm table-borderless small">
                    <tr>
                        <td class="text-muted">Base Distance Fee:</td>
                        <td class="text-end">₹<?= number_format($base_km_fee, 2) ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Tonnage Weight Fee:</td>
                        <td class="text-end">₹<?= number_format($weight_fee, 2) ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Subtotal:</td>
                        <td class="text-end fw-semibold">₹<?= number_format($subtotal, 2) ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Tax &amp; Levies (5%):</td>
                        <td class="text-end">₹<?= number_format($tax, 2) ?></td>
                    </tr>
                    <tr class="border-top">
                        <td class="fw-bold text-dark pt-2">Total Amount:</td>
                        <td class="text-end fw-bold text-success pt-2 h5">₹<?= number_format($booking['price'], 2) ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- Terms footer -->
        <div class="receipt-border pt-3 mb-4 text-center text-muted small">
            <p class="mb-1"><i class="fa-solid fa-shield-halved me-1 text-success"></i> This receipt constitutes a legal proof of booking request creation.</p>
            <p>For support inquiries, contact the Ludhiana Helpdesk quoting the Receipt ID.</p>
        </div>

        <!-- Buttons -->
        <div class="text-center no-print mt-4">
            <button onclick="window.print()" class="btn btn-primary px-4 me-2"><i class="fa-solid fa-print me-2"></i>Print Receipt</button>
            <button onclick="window.close()" class="btn btn-outline-secondary px-4"><i class="fa-solid fa-circle-xmark me-2"></i>Close Tab</button>
        </div>
    </div>

</body>
</html>
