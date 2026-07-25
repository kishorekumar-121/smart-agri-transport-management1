<?php
// C:\Users\kisho\.gemini\antigravity\scratch\smart-agri-transport\config\db.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$db_host = getenv('DB_HOST') ?: '127.0.0.1';
$db_user = getenv('DB_USER') ?: 'root';
$db_pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '966342UNPX7DQRPK@';
$db_name = getenv('DB_NAME') ?: 'smart_agri_db';
$db_port = getenv('DB_PORT') ?: '3306';

define('DB_HOST', $db_host);
define('DB_USER', $db_user);
define('DB_PASS', $db_pass);
define('DB_NAME', $db_name);
define('DB_PORT', $db_port);

$conn = null;
$db_error = null;
$is_mocked = false;

try {
    $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $conn = new PDO($dsn, DB_USER, DB_PASS);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $db_error = $e->getMessage();
    $is_mocked = true;
}

// Helper query function that works for BOTH Live SQL and Mock Session DB
function db_query($sql, $params = []) {
    global $conn, $is_mocked;
    if (!$is_mocked) {
        try {
            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            // Log or fallback
            error_log("DB Query Error: " . $e->getMessage());
        }
    }
    return null; // Mock query calls should bypass raw queries or be handled manually
}

// Set up Mock Data in session if DB is not available
if ($is_mocked) {
    if (!isset($_SESSION['mock_users'])) {
        $_SESSION['mock_users'] = [
            1 => ['id' => 1, 'name' => 'System Admin', 'email' => 'admin@agriport.com', 'password' => password_hash('password123', PASSWORD_DEFAULT), 'role' => 'admin', 'status' => 'active'],
            2 => ['id' => 2, 'name' => 'Rajesh Patel', 'email' => 'rajesh@farmer.com', 'password' => password_hash('password123', PASSWORD_DEFAULT), 'role' => 'farmer', 'status' => 'active'],
            3 => ['id' => 3, 'name' => 'Amara Singh', 'email' => 'amara@farmer.com', 'password' => password_hash('password123', PASSWORD_DEFAULT), 'role' => 'farmer', 'status' => 'active'],
            4 => ['id' => 4, 'name' => 'Devendra Kurup', 'email' => 'dev@farmer.com', 'password' => password_hash('password123', PASSWORD_DEFAULT), 'role' => 'farmer', 'status' => 'active'],
            5 => ['id' => 5, 'name' => 'Sohan Lal', 'email' => 'sohan@provider.com', 'password' => password_hash('password123', PASSWORD_DEFAULT), 'role' => 'provider', 'status' => 'active'],
            6 => ['id' => 6, 'name' => 'Vikram Logistics', 'email' => 'vikram@provider.com', 'password' => password_hash('password123', PASSWORD_DEFAULT), 'role' => 'provider', 'status' => 'active'],
            7 => ['id' => 7, 'name' => 'KISHORE', 'email' => 'kishorekumarkt1@gmail.com', 'password' => password_hash('UNPX7DQRPK', PASSWORD_DEFAULT), 'role' => 'admin', 'status' => 'active']
        ];

        $_SESSION['mock_farmers'] = [
            1 => ['id' => 1, 'user_id' => 2, 'phone' => '+91 98765 43210', 'address' => 'Green Valley Farms, Sector 4, Nagpur', 'farm_size' => 12.50],
            2 => ['id' => 2, 'user_id' => 3, 'phone' => '+91 98123 45678', 'address' => 'Rosewood Farm Estates, Bathinda, Punjab', 'farm_size' => 25.00],
            3 => ['id' => 3, 'user_id' => 4, 'phone' => '+91 94444 88888', 'address' => 'Hillside Organic Orchard, Coorg, Karnataka', 'farm_size' => 8.20]
        ];

        $_SESSION['mock_providers'] = [
            1 => ['id' => 1, 'user_id' => 5, 'company_name' => 'Kisan Agri Freight', 'phone' => '+91 99988 87777', 'address' => 'Logistics Park, Hubli, Karnataka', 'license_number' => 'KA-25-A-10293', 'rating' => 4.80],
            2 => ['id' => 2, 'user_id' => 6, 'company_name' => 'Vikram Cold & Dry Logistics', 'phone' => '+91 95555 44444', 'address' => 'GT Road Bypass, Ludhiana, Punjab', 'license_number' => 'PB-10-G-99811', 'rating' => 4.55]
        ];

        $_SESSION['mock_vehicles'] = [
            1 => ['id' => 1, 'provider_id' => 1, 'vehicle_number' => 'KA-25-F-4321', 'model' => 'Tata LPT 1613 Truck', 'capacity_tons' => 10.00, 'type' => 'truck', 'status' => 'active', 'current_location' => 'Nagpur District Hub'],
            2 => ['id' => 2, 'provider_id' => 1, 'vehicle_number' => 'KA-25-Y-7788', 'model' => 'Mahindra Bolero Pik-Up', 'capacity_tons' => 1.50, 'type' => 'pickup', 'status' => 'in_use', 'current_location' => 'Hubli Transit Yard'],
            3 => ['id' => 3, 'provider_id' => 2, 'vehicle_number' => 'PB-10-H-1234', 'model' => 'Ashok Leyland Ecomet', 'capacity_tons' => 7.50, 'type' => 'truck', 'status' => 'active', 'current_location' => 'Bathinda Storage'],
            4 => ['id' => 4, 'provider_id' => 2, 'vehicle_number' => 'PB-10-C-5678', 'model' => 'Eicher Pro Refrigerated', 'capacity_tons' => 5.00, 'type' => 'refrigerated', 'status' => 'active', 'current_location' => 'Ludhiana Ice Depot']
        ];

        $_SESSION['mock_bookings'] = [
            1 => [
                'id' => 1, 'farmer_id' => 1, 'vehicle_id' => 1, 'crop_type' => 'Wheat Sharbati', 'crop_weight' => 8.50,
                'pickup_location' => 'Nagpur Farms', 'delivery_location' => 'APMC Mandi Pune', 'distance_km' => 420.00,
                'price' => 18500.00, 'status' => 'delivered', 'created_at' => '2026-07-01 10:30:00',
                'route_data' => '[[21.1458,79.0882],[20.5937,78.9629],[19.9755,77.9472],[19.0760,74.8777],[18.5204,73.8567]]'
            ],
            2 => [
                'id' => 2, 'farmer_id' => 2, 'vehicle_id' => 3, 'crop_type' => 'Potatoes (Kufri)', 'crop_weight' => 6.00,
                'pickup_location' => 'Bathinda Farm Sector 3', 'delivery_location' => 'Delhi Azadpur Mandi', 'distance_km' => 320.00,
                'price' => 14200.00, 'status' => 'in_transit', 'created_at' => '2026-07-06 08:15:00',
                'route_data' => '[[30.2110,74.9454],[29.9695,75.3873],[29.6857,76.3264],[28.9845,77.0125],[28.7161,77.1706]]'
            ],
            3 => [
                'id' => 3, 'farmer_id' => 3, 'vehicle_id' => null, 'crop_type' => 'Fresh Apples', 'crop_weight' => 4.00,
                'pickup_location' => 'Coorg Apple Orchards', 'delivery_location' => 'Mangalore Harbor Cold Store', 'distance_km' => 135.00,
                'price' => 7500.00, 'status' => 'pending', 'created_at' => '2026-07-06 14:20:00',
                'route_data' => null
            ]
        ];

        $_SESSION['mock_deliveries'] = [
            1 => ['id' => 1, 'booking_id' => 1, 'provider_id' => 1, 'status' => 'completed', 'pickup_time' => '2026-07-01 08:00:00', 'delivery_time' => '2026-07-02 11:30:00'],
            2 => ['id' => 2, 'booking_id' => 2, 'provider_id' => 2, 'status' => 'active', 'pickup_time' => '2026-07-06 06:00:00', 'delivery_time' => null]
        ];

        $_SESSION['mock_tracking'] = [
            2 => ['id' => 1, 'booking_id' => 2, 'latitude' => 29.6857, 'longitude' => 76.3264]
        ];

        $_SESSION['mock_payments'] = [
            1 => ['id' => 1, 'booking_id' => 1, 'amount' => 18500.00, 'payment_method' => 'Net Banking', 'status' => 'paid', 'created_at' => '2026-07-01 10:35:00'],
            2 => ['id' => 2, 'booking_id' => 2, 'amount' => 14200.00, 'payment_method' => 'Wallet Payout', 'status' => 'paid', 'created_at' => '2026-07-06 08:20:00'],
            3 => ['id' => 3, 'booking_id' => 3, 'amount' => 7500.00, 'payment_method' => 'Cash on Delivery', 'status' => 'pending', 'created_at' => '2026-07-06 14:20:00']
        ];

        $_SESSION['mock_feedback'] = [
            1 => ['id' => 1, 'booking_id' => 1, 'rating' => 5, 'comments' => 'Excellent service, delivery was quick and driver was very professional. Crops arrived fresh.', 'created_at' => '2026-07-02 12:00:00']
        ];

        $_SESSION['mock_settings'] = [
            'base_rate_per_km' => 15.00,
            'base_rate_per_ton' => 50.00,
            'commission_percent' => 10.00,
            'tax_percent' => 5.00
        ];

        $_SESSION['mock_initialized'] = true;
    }
}
?>
