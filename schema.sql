-- SQL Schema for Smart Agri Transport Management System
-- Database name: smart_agri_db

CREATE DATABASE IF NOT EXISTS `smart_agri_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `smart_agri_db`;

-- 1. Users Table (Unified authentication credentials)
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('farmer', 'provider', 'admin') NOT NULL,
    `status` ENUM('active', 'inactive') DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Farmers Table (Extended details for farmers)
CREATE TABLE IF NOT EXISTS `farmers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `phone` VARCHAR(20) NOT NULL,
    `address` VARCHAR(255) NOT NULL,
    `farm_size` DECIMAL(10,2) DEFAULT 0.00, -- in acres
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Transport Providers Table (Extended details for transport providers)
CREATE TABLE IF NOT EXISTS `transport_providers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `company_name` VARCHAR(100) NOT NULL,
    `phone` VARCHAR(20) NOT NULL,
    `address` VARCHAR(255) NOT NULL,
    `license_number` VARCHAR(50) NOT NULL,
    `rating` DECIMAL(3,2) DEFAULT 5.00,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Vehicles Table
CREATE TABLE IF NOT EXISTS `vehicles` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `provider_id` INT NOT NULL,
    `vehicle_number` VARCHAR(20) NOT NULL UNIQUE,
    `model` VARCHAR(100) NOT NULL,
    `capacity_tons` DECIMAL(5,2) NOT NULL,
    `type` ENUM('pickup', 'truck', 'refrigerated') NOT NULL DEFAULT 'truck',
    `status` ENUM('active', 'in_use', 'maintenance') DEFAULT 'active',
    `current_location` VARCHAR(100) DEFAULT 'Main Hub',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`provider_id`) REFERENCES `transport_providers`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Bookings Table
CREATE TABLE IF NOT EXISTS `bookings` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `farmer_id` INT NOT NULL,
    `vehicle_id` INT DEFAULT NULL,
    `crop_type` VARCHAR(100) NOT NULL,
    `crop_weight` DECIMAL(5,2) NOT NULL, -- in tons
    `pickup_location` VARCHAR(255) NOT NULL,
    `delivery_location` VARCHAR(255) NOT NULL,
    `distance_km` DECIMAL(8,2) NOT NULL,
    `price` DECIMAL(10,2) NOT NULL,
    `status` ENUM('pending', 'allocated', 'in_transit', 'delivered', 'cancelled') DEFAULT 'pending',
    `route_data` TEXT DEFAULT NULL, -- JSON coordinate path for simulation
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`farmer_id`) REFERENCES `farmers`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Deliveries Table
CREATE TABLE IF NOT EXISTS `deliveries` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `booking_id` INT NOT NULL,
    `provider_id` INT NOT NULL,
    `status` ENUM('pending', 'active', 'completed') DEFAULT 'pending',
    `pickup_time` DATETIME DEFAULT NULL,
    `delivery_time` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`provider_id`) REFERENCES `transport_providers`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. Tracking Table (Real-time GPS coordinate simulations)
CREATE TABLE IF NOT EXISTS `tracking` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `booking_id` INT NOT NULL,
    `latitude` DECIMAL(10,8) NOT NULL,
    `longitude` DECIMAL(11,8) NOT NULL,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. Payments Table
CREATE TABLE IF NOT EXISTS `payments` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `booking_id` INT NOT NULL,
    `amount` DECIMAL(10,2) NOT NULL,
    `payment_method` VARCHAR(50) NOT NULL DEFAULT 'Wallet/Card',
    `status` ENUM('pending', 'paid', 'refunded') DEFAULT 'pending',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 9. Feedback Table
CREATE TABLE IF NOT EXISTS `feedback` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `booking_id` INT NOT NULL,
    `rating` INT NOT NULL CHECK (`rating` >= 1 AND `rating` <= 5),
    `comments` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- =========================================================================
-- POPULATING SAMPLE DATA
-- Password hashes are for 'password123' ($2y$10$tMh4zNf.021qG90s4m.g4OBQn4eT6jFp0BqT7W5.XGgC.7B7eT.jG)
-- =========================================================================

-- Admin User
INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `status`) VALUES
(1, 'System Admin', 'admin@agriport.com', '$2y$10$tMh4zNf.021qG90s4m.g4OBQn4eT6jFp0BqT7W5.XGgC.7B7eT.jG', 'admin', 'active');

-- Farmers Users
INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `status`) VALUES
(2, 'Rajesh Patel', 'rajesh@farmer.com', '$2y$10$tMh4zNf.021qG90s4m.g4OBQn4eT6jFp0BqT7W5.XGgC.7B7eT.jG', 'farmer', 'active'),
(3, 'Amara Singh', 'amara@farmer.com', '$2y$10$tMh4zNf.021qG90s4m.g4OBQn4eT6jFp0BqT7W5.XGgC.7B7eT.jG', 'farmer', 'active'),
(4, 'Devendra Kurup', 'dev@farmer.com', '$2y$10$tMh4zNf.021qG90s4m.g4OBQn4eT6jFp0BqT7W5.XGgC.7B7eT.jG', 'farmer', 'active');

-- Farmers Profiles
INSERT INTO `farmers` (`id`, `user_id`, `phone`, `address`, `farm_size`) VALUES
(1, 2, '+91 98765 43210', 'Green Valley Farms, Sector 4, Nagpur', 12.50),
(2, 3, '+91 98123 45678', 'Rosewood Farm Estates, Bathinda, Punjab', 25.00),
(3, 4, '+91 94444 88888', 'Hillside Organic Orchard, Coorg, Karnataka', 8.20);

-- Transport Providers Users
INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `status`) VALUES
(5, 'Sohan Lal', 'sohan@provider.com', '$2y$10$tMh4zNf.021qG90s4m.g4OBQn4eT6jFp0BqT7W5.XGgC.7B7eT.jG', 'provider', 'active'),
(6, 'Vikram Logistics', 'vikram@provider.com', '$2y$10$tMh4zNf.021qG90s4m.g4OBQn4eT6jFp0BqT7W5.XGgC.7B7eT.jG', 'provider', 'active');

-- Transport Providers Profiles
INSERT INTO `transport_providers` (`id`, `user_id`, `company_name`, `phone`, `address`, `license_number`, `rating`) VALUES
(1, 5, 'Kisan Agri Freight', '+91 99988 87777', 'Logistics Park, Hubli, Karnataka', 'KA-25-A-10293', 4.80),
(2, 6, 'Vikram Cold & Dry Logistics', '+91 95555 44444', 'GT Road Bypass, Ludhiana, Punjab', 'PB-10-G-99811', 4.55);

-- Vehicles
INSERT INTO `vehicles` (`id`, `provider_id`, `vehicle_number`, `model`, `capacity_tons`, `type`, `status`, `current_location`) VALUES
(1, 1, 'KA-25-F-4321', 'Tata LPT 1613 Truck', 10.00, 'truck', 'active', 'Nagpur District Hub'),
(2, 1, 'KA-25-Y-7788', 'Mahindra Bolero Pik-Up', 1.50, 'pickup', 'in_use', 'Hubli Transit Yard'),
(3, 2, 'PB-10-H-1234', 'Ashok Leyland Ecomet', 7.50, 'truck', 'active', 'Bathinda Storage'),
(4, 2, 'PB-10-C-5678', 'Eicher Pro Refrigerated', 5.00, 'refrigerated', 'active', 'Ludhiana Ice Depot');

-- Bookings (Completed, In-Transit, and Pending requests)
-- Completed booking
INSERT INTO `bookings` (`id`, `farmer_id`, `vehicle_id`, `crop_type`, `crop_weight`, `pickup_location`, `delivery_location`, `distance_km`, `price`, `status`, `route_data`) VALUES
(1, 1, 1, 'Wheat Sharbati', 8.50, 'Nagpur Farms', 'APMC Mandi Pune', 420.00, 18500.00, 'delivered', '[[21.1458,79.0882],[20.5937,78.9629],[19.9755,77.9472],[19.0760,74.8777],[18.5204,73.8567]]');

-- In-Transit booking
INSERT INTO `bookings` (`id`, `farmer_id`, `vehicle_id`, `crop_type`, `crop_weight`, `pickup_location`, `delivery_location`, `distance_km`, `price`, `status`, `route_data`) VALUES
(2, 2, 3, 'Potatoes (Kufri)', 6.00, 'Bathinda Farm Sector 3', 'Delhi Azadpur Mandi', 320.00, 14200.00, 'in_transit', '[[30.2110,74.9454],[29.9695,75.3873],[29.6857,76.3264],[28.9845,77.0125],[28.7161,77.1706]]');

-- Pending booking (awaiting allocation)
INSERT INTO `bookings` (`id`, `farmer_id`, `vehicle_id`, `crop_type`, `crop_weight`, `pickup_location`, `delivery_location`, `distance_km`, `price`, `status`) VALUES
(3, 3, NULL, 'Fresh Apples', 4.00, 'Coorg Apple Orchards', 'Mangalore Harbor Cold Store', 135.00, 7500.00, 'pending');

-- Deliveries
INSERT INTO `deliveries` (`id`, `booking_id`, `provider_id`, `status`, `pickup_time`, `delivery_time`) VALUES
(1, 1, 1, 'completed', '2026-07-01 08:00:00', '2026-07-02 11:30:00'),
(2, 2, 2, 'active', '2026-07-06 06:00:00', NULL);

-- Tracking points for in_transit booking
INSERT INTO `tracking` (`id`, `booking_id`, `latitude`, `longitude`) VALUES
(1, 2, 29.6857, 76.3264);

-- Payments
INSERT INTO `payments` (`id`, `booking_id`, `amount`, `payment_method`, `status`) VALUES
(1, 1, 18500.00, 'Net Banking', 'paid'),
(2, 2, 14200.00, 'Wallet Payout', 'paid'),
(3, 3, 7500.00, 'Cash on Delivery', 'pending');

-- Feedback
INSERT INTO `feedback` (`id`, `booking_id`, `rating`, `comments`) VALUES
(1, 1, 5, 'Excellent service, delivery was quick and driver was very professional. Crops arrived fresh.');
