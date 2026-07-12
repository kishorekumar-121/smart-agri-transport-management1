<?php
// C:\Users\kisho\.gemini\antigravity\scratch\smart-agri-transport\farmer\book.php

require_once __DIR__ . '/../includes/auth.php';
$farmer_user = require_role('farmer');
$farmer_profile = $farmer_user['profile'];

global $conn, $is_mocked;

$error_msg = "";
$success_msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $crop_type = trim($_POST['crop_type'] ?? '');
    $crop_weight = floatval($_POST['crop_weight'] ?? 0);
    $pickup = trim($_POST['pickup'] ?? '');
    $delivery = trim($_POST['delivery'] ?? '');
    $vehicle_type = trim($_POST['vehicle_type'] ?? 'truck');
    
    // Read dynamic distance from form or fallback to route simulation
    $distance = floatval($_POST['distance'] ?? 0);
    $route_key = 'nagpur_pune'; // default fallback mapping
    
    if ($distance <= 0) {
        $distance = 150.00; // default mock
        if (stripos($pickup, 'nagpur') !== false || stripos($delivery, 'pune') !== false) {
            $distance = 420.00;
        } elseif (stripos($pickup, 'bathinda') !== false || stripos($delivery, 'delhi') !== false) {
            $distance = 320.00;
        } elseif (stripos($pickup, 'coorg') !== false || stripos($delivery, 'mangalore') !== false) {
            $distance = 135.00;
        }
    }
    
    // Map coordinate demonstration routes
    if (stripos($pickup, 'bathinda') !== false || stripos($delivery, 'delhi') !== false) {
        $route_key = 'bathinda_delhi';
    } elseif (stripos($pickup, 'coorg') !== false || stripos($delivery, 'mangalore') !== false) {
        $route_key = 'coorg_mangalore';
    }
    
    // Cost computation
    $base_km = 15.00;
    $base_ton = 50.00;
    
    if ($is_mocked) {
        $settings = $_SESSION['mock_settings'] ?? ['base_rate_per_km' => 15, 'base_rate_per_ton' => 50];
        $base_km = $settings['base_rate_per_km'];
        $base_ton = $settings['base_rate_per_ton'];
    } else {
        // Fallback or read from settings/db if defined. Since settings is basic, use constants or defaults
    }
    
    $price = ($base_km * $distance) + ($crop_weight * $base_ton);
    if ($vehicle_type === 'refrigerated') {
        $price *= 1.25; // 25% premium for cold chain logistics
    }
    
    $price = round($price, 2);
    
    if (empty($crop_type) || $crop_weight <= 0 || empty($pickup) || empty($delivery)) {
        $error_msg = "Please fill all required inputs correctly.";
    } else {
        if (!$is_mocked) {
            try {
                // Insert booking
                $stmt = $conn->prepare("INSERT INTO bookings (farmer_id, crop_type, crop_weight, pickup_location, delivery_location, distance_km, price, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");
                $stmt->execute([$farmer_profile['id'], $crop_type, $crop_weight, $pickup, $delivery, $distance, $price]);
                $booking_id = $conn->lastInsertId();
                
                // Add default pending payment record
                $p_stmt = $conn->prepare("INSERT INTO payments (booking_id, amount, payment_method, status) VALUES (?, ?, 'Cash on Delivery', 'pending')");
                $p_stmt->execute([$booking_id, $price]);
                
                $success_msg = "Transport request created successfully! Awaiting logistics vehicle allocation.";
            } catch (PDOException $e) {
                $error_msg = "Database Error: " . $e->getMessage();
            }
        } else {
            // Mock insert session
            $booking_id = max(array_keys($_SESSION['mock_bookings'])) + 1;
            
            // Map coordinates based on route selection for simulated leaflet tracking
            $route_coords = '[[21.1458,79.0882],[20.5937,78.9629],[18.5204,73.8567]]'; // default
            if ($route_key === 'bathinda_delhi') {
                $route_coords = '[[30.2110,74.9454],[29.6857,76.3264],[28.7161,77.1706]]';
            } elseif ($route_key === 'coorg_mangalore') {
                $route_coords = '[[12.4244,75.7382],[12.5855,75.5684],[12.8701,74.8801]]';
            }
            
            $_SESSION['mock_bookings'][$booking_id] = [
                'id' => $booking_id,
                'farmer_id' => $farmer_profile['id'],
                'vehicle_id' => null,
                'crop_type' => $crop_type,
                'crop_weight' => $crop_weight,
                'pickup_location' => $pickup,
                'delivery_location' => $delivery,
                'distance_km' => $distance,
                'price' => $price,
                'status' => 'pending',
                'route_data' => $route_coords,
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            // Add payment
            $_SESSION['mock_payments'][$booking_id] = [
                'id' => $booking_id,
                'booking_id' => $booking_id,
                'amount' => $price,
                'payment_method' => 'Cash on Delivery',
                'status' => 'pending',
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            $success_msg = "Transport request created successfully! Awaiting logistics vehicle allocation (Demo Mode).";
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
                    <i class="fa-solid fa-user-gear text-success display-6 mb-2"></i>
                    <h5 class="fw-bold mb-0"><?= htmlspecialchars($farmer_user['name']) ?></h5>
                    <span class="badge bg-success-subtle text-success small mt-1">Farmer Portal</span>
                </div>
                <div class="d-flex flex-column gap-1">
                    <a href="/farmer/dashboard.php" class="sidebar-link"><i class="fa-solid fa-gauge"></i> Dashboard Overview</a>
                    <a href="/farmer/book.php" class="sidebar-link active"><i class="fa-solid fa-truck-pickup"></i> Book Transport</a>
                    <a href="/farmer/history.php" class="sidebar-link"><i class="fa-solid fa-clock-rotate-left"></i> Booking History</a>
                    <a href="/logout.php" class="sidebar-link text-danger"><i class="fa-solid fa-right-from-bracket"></i> Sign Out</a>
                </div>
            </div>
        </div>

        <!-- Bookings Request Form Area -->
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="fw-bold text-primary mb-1">Book Transport</h2>
                    <p class="text-muted small">Fill out crop metrics and dispatch route parameters.</p>
                </div>
                <a href="/farmer/dashboard.php" class="btn btn-outline-primary"><i class="fa-solid fa-arrow-left me-2"></i>Back to Dashboard</a>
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

            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="glass-card p-4">
                        <form method="POST" action="" class="needs-validation" novalidate id="booking-form">
                            <!-- Crop Details -->
                            <h5 class="fw-bold text-success mb-3"><i class="fa-solid fa-wheat-awn me-2"></i>Crop Details</h5>
                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <label for="crop_type" class="form-label">Crop Type / Name</label>
                                    <input type="text" class="form-control" id="crop_type" name="crop_type" required placeholder="Wheat Sharbati">
                                    <div class="invalid-feedback">Please enter crop type.</div>
                                </div>
                                <div class="col-md-6">
                                    <label for="crop_weight" class="form-label">Weight (Tons)</label>
                                    <input type="number" step="0.01" min="0.1" class="form-control" id="crop_weight" name="crop_weight" required placeholder="8.50" onchange="calculatePrice()">
                                    <div class="invalid-feedback">Please enter a valid weight (min 0.1 tons).</div>
                                </div>
                            </div>

                            <!-- Route & Dispatch parameters -->
                            <h5 class="fw-bold text-info mb-3"><i class="fa-solid fa-route me-2"></i>Dispatch Details</h5>
                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <label for="pickup" class="form-label">Pickup Location</label>
                                    <select class="form-select" id="pickup" name="pickup" required onchange="calculatePrice(); updateRouteBanner();">
                                        <option value="">Select Pickup Farm</option>
                                        <option value="Nagpur Farms">Nagpur Farms, Maharashtra</option>
                                        <option value="Bathinda Farm Sector 3">Bathinda Farms, Punjab</option>
                                        <option value="Coorg Apple Orchards">Coorg Orchards, Karnataka</option>
                                    </select>
                                    <div class="invalid-feedback">Please select pickup farm.</div>
                                </div>
                                <div class="col-md-6">
                                    <label for="delivery" class="form-label">Delivery Destination</label>
                                    <select class="form-select" id="delivery" name="delivery" required onchange="calculatePrice(); updateRouteBanner();">
                                        <option value="">Select Mandi / Market</option>
                                        <option value="APMC Mandi Pune">APMC Mandi Pune, Maharashtra</option>
                                        <option value="Delhi Azadpur Mandi">Azadpur Mandi, Delhi</option>
                                        <option value="Mangalore Harbor Cold Store">Mangalore Harbor Cold Store, Karnataka</option>
                                    </select>
                                    <div class="invalid-feedback">Please select delivery mandi.</div>
                                </div>
                                <div class="col-md-12">
                                    <label for="vehicle_type" class="form-label">Required Vehicle Type</label>
                                    <select class="form-select" id="vehicle_type" name="vehicle_type" required onchange="calculatePrice()">
                                        <option value="truck">Standard Cargo Truck (Non-Refrigerated)</option>
                                        <option value="pickup">Light Pickup Truck (Quick Transport)</option>
                                        <option value="refrigerated">Refrigerated Cold Chain Truck (+25% Premium)</option>
                                    </select>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 py-2"><i class="fa-solid fa-paper-plane me-2"></i>Submit Booking Request</button>
                        </form>
                    </div>
                </div>

                <!-- Price Estimations and AI Route Simulation -->
                <div class="col-lg-5">
                    <div class="glass-card p-4 mb-4 text-center bg-success-subtle border-success-subtle">
                        <h6 class="text-uppercase text-success fw-bold small mb-2">Estimated Transport Fee</h6>
                        <h2 class="fw-bold text-primary mb-1">₹<span id="display-fee">0.00</span></h2>
                        <p class="text-secondary small mb-0">Inclusive of platform service commissions.</p>
                        <hr class="my-3">
                        <div class="row g-2 text-start small text-muted">
                            <div class="col-6">Distance:</div>
                            <div class="col-6 text-end fw-semibold text-dark"><span id="display-dist">0</span> km</div>
                            <div class="col-6">Vehicle Class:</div>
                            <div class="col-6 text-end fw-semibold text-dark"><span id="display-class">Standard</span></div>
                        </div>
                    </div>

                    <!-- Optimized Route Module Simulation card -->
                    <div class="glass-card p-4">
                        <h5 class="fw-bold text-primary mb-3"><i class="fa-solid fa-circle-nodes me-2"></i>Route Optimizer</h5>
                        <div id="optimizer-status" class="small text-muted py-3 text-center border rounded bg-light">
                            Select both pickup and delivery locations to simulate optimized routing parameters.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="/js/map.js"></script>
<script>
    function calculatePrice() {
        const weight = parseFloat(document.getElementById('crop_weight').value) || 0;
        const pickup = document.getElementById('pickup').value;
        const delivery = document.getElementById('delivery').value;
        const vehicle = document.getElementById('vehicle_type').value;
        
        let distance = 0;
        
        // Match simple mock routes
        if (pickup === 'Nagpur Farms' && delivery === 'APMC Mandi Pune') {
            distance = 420;
        } else if (pickup === 'Bathinda Farm Sector 3' && delivery === 'Delhi Azadpur Mandi') {
            distance = 320;
        } else if (pickup === 'Coorg Apple Orchards' && delivery === 'Mangalore Harbor Cold Store') {
            distance = 135;
        } else if (pickup !== "" && delivery !== "") {
            // General fallback route distance
            distance = 180;
        }
        
        // Read constants
        const base_km = 15;
        const base_ton = 50;
        
        let price = 0;
        if (distance > 0 && weight > 0) {
            price = (base_km * distance) + (weight * base_ton);
            if (vehicle === 'refrigerated') {
                price *= 1.25;
            }
        }
        
        document.getElementById('display-fee').textContent = price.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
        document.getElementById('display-dist').textContent = distance;
        
        let classLabel = 'Standard';
        if (vehicle === 'pickup') classLabel = 'Pickup';
        if (vehicle === 'refrigerated') classLabel = 'Cold Chain';
        document.getElementById('display-class').textContent = classLabel;
    }
    
    function updateRouteBanner() {
        const pickup = document.getElementById('pickup').value;
        const delivery = document.getElementById('delivery').value;
        
        if (pickup && delivery) {
            simulateRouteOptimization(pickup, delivery, 'optimizer-status');
        } else {
            document.getElementById('optimizer-status').innerHTML = `
                Select both pickup and delivery locations to simulate optimized routing parameters.
            `;
        }
    }
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
