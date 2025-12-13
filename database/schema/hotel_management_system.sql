-- =====================================================
-- Hotel Management System Database Schema
-- Database: hotel_management_system
-- DBMS: MariaDB/MySQL
-- Version: 1.0.0
-- =====================================================

-- Drop database if exists and create new one


USE `hotel_management_system`;

-- =====================================================
-- Table: users (renamed from profile for clarity)
-- =====================================================
CREATE TABLE `users` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `first_name` VARCHAR(50) DEFAULT NULL,
    `last_name` VARCHAR(50) DEFAULT NULL,
    `phone` VARCHAR(20) DEFAULT NULL,
    `role` ENUM('admin', 'manager', 'staff') NOT NULL DEFAULT 'staff',
    `profile_picture` VARCHAR(255) DEFAULT NULL,
    `is_active` BOOLEAN NOT NULL DEFAULT TRUE,
    `last_login` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_email` (`email`),
    INDEX `idx_username` (`username`),
    INDEX `idx_role` (`role`),
    INDEX `idx_phone` (`phone`),
    INDEX `idx_full_name` (`last_name`, `first_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Table: room_types
-- =====================================================
CREATE TABLE `room_types` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `type_name` VARCHAR(50) NOT NULL UNIQUE,
    `base_price` DECIMAL(10,2) NOT NULL,
    `description` TEXT,
    `max_occupancy` INT(11) NOT NULL DEFAULT 2,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Table: rooms
-- =====================================================
CREATE TABLE `rooms` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `room_number` VARCHAR(10) NOT NULL UNIQUE,
    `room_type_id` INT(11) UNSIGNED NOT NULL,
    `floor` INT(11) NOT NULL,
    `capacity` INT(11) NOT NULL,
    `price_per_night` DECIMAL(10,2) NOT NULL,
    `status` ENUM('Available', 'Occupied', 'Reserved', 'Maintenance', 'Out of Order') NOT NULL DEFAULT 'Available',
    `description` TEXT,
    `amenities` TEXT COMMENT 'JSON array of amenities',
    `last_cleaned` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`room_type_id`) REFERENCES `room_types`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX `idx_room_number` (`room_number`),
    INDEX `idx_status` (`status`),
    INDEX `idx_room_type` (`room_type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Table: guests
-- =====================================================
CREATE TABLE `guests` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `first_name` VARCHAR(50) NOT NULL,
    `last_name` VARCHAR(50) NOT NULL,
    `email` VARCHAR(100) NOT NULL,
    `phone` VARCHAR(20) NOT NULL,
    `address` TEXT,
    `city` VARCHAR(50),
    `state` VARCHAR(50),
    `country` VARCHAR(50),
    `postal_code` VARCHAR(20),
    `id_type` ENUM('Passport', 'Driver License', 'National ID', 'Other') NOT NULL,
    `id_number` VARCHAR(50) NOT NULL,
    `date_of_birth` DATE DEFAULT NULL,
    `nationality` VARCHAR(50),
    `is_vip` BOOLEAN NOT NULL DEFAULT FALSE,
    `preferences` TEXT COMMENT 'JSON object for guest preferences',
    `total_stays` INT(11) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `unique_email` (`email`),
    INDEX `idx_email` (`email`),
    INDEX `idx_phone` (`phone`),
    INDEX `idx_name` (`last_name`, `first_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Table: reservations
-- =====================================================
CREATE TABLE `reservations` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `reservation_number` VARCHAR(20) NOT NULL UNIQUE,
    `guest_id` INT(11) UNSIGNED NOT NULL,
    `room_id` INT(11) UNSIGNED NOT NULL,
    `check_in_date` DATE NOT NULL,
    `check_out_date` DATE NOT NULL,
    `actual_check_in` DATETIME DEFAULT NULL,
    `actual_check_out` DATETIME DEFAULT NULL,
    `adults` INT(11) NOT NULL DEFAULT 1,
    `children` INT(11) NOT NULL DEFAULT 0,
    `status` ENUM('Pending', 'Confirmed', 'Checked-In', 'Checked-Out', 'Cancelled', 'No-Show') NOT NULL DEFAULT 'Pending',
    `total_amount` DECIMAL(10,2) NOT NULL,
    `paid_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `special_requests` TEXT,
    `cancellation_reason` TEXT,
    `cancelled_at` DATETIME DEFAULT NULL,
    `cancelled_by` INT(11) UNSIGNED DEFAULT NULL,
    `created_by` INT(11) UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`guest_id`) REFERENCES `guests`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (`room_id`) REFERENCES `rooms`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (`cancelled_by`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    UNIQUE KEY `unique_reservation_number` (`reservation_number`),
    INDEX `idx_guest` (`guest_id`),
    INDEX `idx_room` (`room_id`),
    INDEX `idx_dates` (`check_in_date`, `check_out_date`),
    INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Table: payments
-- =====================================================
CREATE TABLE `payments` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `payment_number` VARCHAR(20) NOT NULL UNIQUE,
    `reservation_id` INT(11) UNSIGNED NOT NULL,
    `amount` DECIMAL(10,2) NOT NULL,
    `payment_method` ENUM('Cash', 'Credit Card', 'Debit Card', 'Bank Transfer', 'Online Payment', 'Check') NOT NULL,
    `payment_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `status` ENUM('Pending', 'Completed', 'Failed', 'Refunded', 'Partial') NOT NULL DEFAULT 'Pending',
    `reference_number` VARCHAR(100),
    `card_last_digits` VARCHAR(4) DEFAULT NULL,
    `notes` TEXT,
    `processed_by` INT(11) UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`reservation_id`) REFERENCES `reservations`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (`processed_by`) REFERENCES `users`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    UNIQUE KEY `unique_payment_number` (`payment_number`),
    INDEX `idx_reservation` (`reservation_id`),
    INDEX `idx_payment_date` (`payment_date`),
    INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Table: room_housekeeping
-- =====================================================
CREATE TABLE `room_housekeeping` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `room_id` INT(11) UNSIGNED NOT NULL,
    `cleaned_by` INT(11) UNSIGNED NOT NULL,
    `cleaning_type` ENUM('Regular', 'Deep', 'Checkout', 'Emergency') NOT NULL DEFAULT 'Regular',
    `status` ENUM('Scheduled', 'In Progress', 'Completed', 'Inspected') NOT NULL DEFAULT 'Scheduled',
    `scheduled_date` DATE NOT NULL,
    `completed_at` DATETIME DEFAULT NULL,
    `inspected_by` INT(11) UNSIGNED DEFAULT NULL,
    `inspected_at` DATETIME DEFAULT NULL,
    `notes` TEXT,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`room_id`) REFERENCES `rooms`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (`cleaned_by`) REFERENCES `users`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (`inspected_by`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX `idx_room` (`room_id`),
    INDEX `idx_scheduled_date` (`scheduled_date`),
    INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Table: services
-- =====================================================
CREATE TABLE `services` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `service_name` VARCHAR(100) NOT NULL,
    `category` ENUM('Room Service', 'Laundry', 'Spa', 'Restaurant', 'Transportation', 'Other') NOT NULL,
    `price` DECIMAL(10,2) NOT NULL,
    `description` TEXT,
    `is_active` BOOLEAN NOT NULL DEFAULT TRUE,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_category` (`category`),
    INDEX `idx_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Table: service_requests
-- =====================================================
CREATE TABLE `service_requests` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `reservation_id` INT(11) UNSIGNED NOT NULL,
    `service_id` INT(11) UNSIGNED NOT NULL,
    `quantity` INT(11) NOT NULL DEFAULT 1,
    `total_price` DECIMAL(10,2) NOT NULL,
    `requested_date` DATETIME NOT NULL,
    `fulfilled_date` DATETIME DEFAULT NULL,
    `status` ENUM('Pending', 'In Progress', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Pending',
    `notes` TEXT,
    `requested_by` INT(11) UNSIGNED NOT NULL,
    `fulfilled_by` INT(11) UNSIGNED DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`reservation_id`) REFERENCES `reservations`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (`service_id`) REFERENCES `services`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (`requested_by`) REFERENCES `users`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (`fulfilled_by`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX `idx_reservation` (`reservation_id`),
    INDEX `idx_service` (`service_id`),
    INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Table: audit_logs
-- =====================================================
CREATE TABLE `audit_logs` (
    `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) UNSIGNED NOT NULL,
    `action` VARCHAR(50) NOT NULL,
    `table_name` VARCHAR(50) NOT NULL,
    `record_id` INT(11) UNSIGNED DEFAULT NULL,
    `old_values` JSON DEFAULT NULL,
    `new_values` JSON DEFAULT NULL,
    `ip_address` VARCHAR(45),
    `user_agent` TEXT,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX `idx_user` (`user_id`),
    INDEX `idx_action` (`action`),
    INDEX `idx_table` (`table_name`),
    INDEX `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Table: login_attempts
-- =====================================================
CREATE TABLE `login_attempts` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `email` VARCHAR(100) NOT NULL,
    `ip_address` VARCHAR(45) NOT NULL,
    `attempted_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `success` BOOLEAN NOT NULL DEFAULT FALSE,
    PRIMARY KEY (`id`),
    INDEX `idx_email` (`email`),
    INDEX `idx_ip` (`ip_address`),
    INDEX `idx_attempted` (`attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Table: settings
-- =====================================================
CREATE TABLE `settings` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `setting_key` VARCHAR(100) NOT NULL UNIQUE,
    `setting_value` TEXT,
    `setting_type` ENUM('string', 'integer', 'boolean', 'json', 'decimal') NOT NULL DEFAULT 'string',
    `category` VARCHAR(50) NOT NULL DEFAULT 'general',
    `description` TEXT,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `unique_key` (`setting_key`),
    INDEX `idx_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Insert default data
-- =====================================================

-- Insert default room types
INSERT INTO `room_types` (`type_name`, `base_price`, `description`, `max_occupancy`) VALUES
('Single', 1500.00, 'Cozy room perfect for solo travelers', 1),
('Double', 2500.00, 'Comfortable room with double bed', 2),
('Suite', 4500.00, 'Luxurious suite with separate living area', 4),
('Deluxe', 3500.00, 'Premium room with enhanced amenities', 3),
('Family', 5000.00, 'Spacious room ideal for families', 5);

-- Insert default admin user (password: admin123)
INSERT INTO `users` (`username`, `email`, `password`, `first_name`, `last_name`, `phone`, `role`, `is_active`) VALUES
('admin', 'admin@hotel.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin', 'User', '+63 912 345 6789', 'admin', TRUE);

-- Insert sample rooms
INSERT INTO `rooms` (`room_number`, `room_type_id`, `floor`, `capacity`, `price_per_night`, `status`, `description`, `amenities`) VALUES
('101', 1, 1, 1, 1500.00, 'Available', 'Comfortable single room with city view', '["WiFi","TV","Air Conditioning","Mini Bar"]'),
('102', 1, 1, 1, 1500.00, 'Available', 'Quiet single room with garden view', '["WiFi","TV","Air Conditioning"]'),
('103', 2, 1, 2, 2500.00, 'Available', 'Spacious double room with balcony', '["WiFi","TV","Air Conditioning","Mini Bar","Balcony"]'),
('104', 2, 1, 2, 2500.00, 'Maintenance', 'Double room undergoing renovation', '["WiFi","TV","Air Conditioning"]'),
('201', 3, 2, 4, 4500.00, 'Available', 'Luxury suite with panoramic view', '["WiFi","TV","Air Conditioning","Mini Bar","Balcony","Jacuzzi","Kitchen"]'),
('202', 4, 2, 3, 3500.00, 'Occupied', 'Deluxe room with premium amenities', '["WiFi","TV","Air Conditioning","Mini Bar","Work Desk","Safe"]'),
('203', 5, 2, 5, 5000.00, 'Available', 'Family room with two bedrooms', '["WiFi","TV","Air Conditioning","Mini Bar","Kitchen","2 Bathrooms"]'),
('301', 3, 3, 4, 4800.00, 'Reserved', 'Penthouse suite with terrace', '["WiFi","TV","Air Conditioning","Mini Bar","Terrace","Jacuzzi","Kitchen"]'),
('302', 4, 3, 3, 3800.00, 'Available', 'Corner deluxe room with sea view', '["WiFi","TV","Air Conditioning","Mini Bar","Work Desk","Safe","Sea View"]'),
('303', 2, 3, 2, 2800.00, 'Available', 'Premium double room on top floor', '["WiFi","TV","Air Conditioning","Mini Bar","Coffee Maker"]');

-- Insert sample services
INSERT INTO `services` (`service_name`, `category`, `price`, `description`) VALUES
('Breakfast in Room', 'Room Service', 500.00, 'Continental breakfast delivered to your room'),
('Lunch/Dinner in Room', 'Room Service', 800.00, 'Full meal service in room'),
('Laundry Service', 'Laundry', 300.00, 'Per bag laundry service'),
('Dry Cleaning', 'Laundry', 500.00, 'Professional dry cleaning service'),
('Full Body Massage', 'Spa', 2000.00, '60-minute relaxing massage'),
('Airport Pickup', 'Transportation', 1500.00, 'Private car from airport'),
('Airport Drop', 'Transportation', 1500.00, 'Private car to airport'),
('City Tour', 'Transportation', 2500.00, 'Half-day guided city tour');

-- Insert default settings
INSERT INTO `settings` (`setting_key`, `setting_value`, `setting_type`, `category`, `description`) VALUES
('hotel_name', 'Grand Hotel Manila', 'string', 'general', 'Hotel name'),
('hotel_email', 'info@grandhotelmanila.com', 'string', 'general', 'Hotel contact email'),
('hotel_phone', '+63 2 1234 5678', 'string', 'general', 'Hotel contact phone'),
('check_in_time', '14:00', 'string', 'booking', 'Standard check-in time'),
('check_out_time', '12:00', 'string', 'booking', 'Standard check-out time'),
('tax_rate', '12', 'decimal', 'billing', 'Tax rate percentage'),
('service_charge', '10', 'decimal', 'billing', 'Service charge percentage'),
('booking_prefix', 'BK', 'string', 'booking', 'Prefix for booking numbers'),
('payment_prefix', 'PAY', 'string', 'billing', 'Prefix for payment numbers'),
('currency', 'PHP', 'string', 'billing', 'Default currency'),
('date_format', 'Y-m-d', 'string', 'general', 'System date format'),
('enable_email_notifications', 'true', 'boolean', 'notifications', 'Enable email notifications'),
('max_login_attempts', '5', 'integer', 'security', 'Maximum login attempts before lockout'),
('lockout_duration', '15', 'integer', 'security', 'Lockout duration in minutes');

-- =====================================================
-- Create Views for Reporting
-- =====================================================

-- View: Room Occupancy Rate
CREATE VIEW `v_room_occupancy` AS
SELECT 
    r.room_number,
    rt.type_name,
    r.status,
    COUNT(res.id) as total_bookings,
    COALESCE(SUM(DATEDIFF(res.check_out_date, res.check_in_date)), 0) as total_nights_booked
FROM rooms r
LEFT JOIN room_types rt ON r.room_type_id = rt.id
LEFT JOIN reservations res ON r.id = res.room_id 
    AND res.status IN ('Confirmed', 'Checked-In', 'Checked-Out')
    AND res.check_in_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
GROUP BY r.id;

-- View: Revenue Summary
CREATE VIEW `v_revenue_summary` AS
SELECT 
    DATE_FORMAT(p.payment_date, '%Y-%m') as month,
    COUNT(DISTINCT p.reservation_id) as total_reservations,
    SUM(p.amount) as total_revenue,
    AVG(p.amount) as average_payment
FROM payments p
WHERE p.status = 'Completed'
GROUP BY DATE_FORMAT(p.payment_date, '%Y-%m');

-- View: Guest Statistics
CREATE VIEW `v_guest_statistics` AS
SELECT 
    g.id,
    CONCAT(g.first_name, ' ', g.last_name) as guest_name,
    g.email,
    COUNT(r.id) as total_stays,
    SUM(p.amount) as total_spent,
    MAX(r.check_out_date) as last_visit,
    CASE 
        WHEN COUNT(r.id) >= 5 THEN 'VIP'
        WHEN COUNT(r.id) >= 3 THEN 'Regular'
        ELSE 'New'
    END as guest_category
FROM guests g
LEFT JOIN reservations r ON g.id = r.guest_id
LEFT JOIN payments p ON r.id = p.reservation_id AND p.status = 'Completed'
GROUP BY g.id;

-- =====================================================
-- Create Triggers
-- =====================================================

DELIMITER $$

-- Trigger: Auto-generate reservation number
CREATE TRIGGER `before_reservation_insert` 
BEFORE INSERT ON `reservations` 
FOR EACH ROW
BEGIN
    IF NEW.reservation_number IS NULL THEN
        SET NEW.reservation_number = CONCAT('BK', DATE_FORMAT(NOW(), '%Y%m%d'), LPAD((SELECT COUNT(*) + 1 FROM reservations WHERE DATE(created_at) = CURDATE()), 4, '0'));
    END IF;
END$$

-- Trigger: Auto-generate payment number
CREATE TRIGGER `before_payment_insert` 
BEFORE INSERT ON `payments` 
FOR EACH ROW
BEGIN
    IF NEW.payment_number IS NULL THEN
        SET NEW.payment_number = CONCAT('PAY', DATE_FORMAT(NOW(), '%Y%m%d'), LPAD((SELECT COUNT(*) + 1 FROM payments WHERE DATE(created_at) = CURDATE()), 4, '0'));
    END IF;
END$$

-- Trigger: Update room status on check-in
CREATE TRIGGER `after_reservation_checkin` 
AFTER UPDATE ON `reservations` 
FOR EACH ROW
BEGIN
    IF NEW.status = 'Checked-In' AND OLD.status != 'Checked-In' THEN
        UPDATE rooms SET status = 'Occupied' WHERE id = NEW.room_id;
    END IF;
    IF NEW.status = 'Checked-Out' AND OLD.status = 'Checked-In' THEN
        UPDATE rooms SET status = 'Available' WHERE id = NEW.room_id;
    END IF;
END$$

-- Trigger: Update guest VIP status
CREATE TRIGGER `after_reservation_complete` 
AFTER UPDATE ON `reservations` 
FOR EACH ROW
BEGIN
    IF NEW.status = 'Checked-Out' AND OLD.status != 'Checked-Out' THEN
        UPDATE guests g
        SET g.total_stays = (SELECT COUNT(*) FROM reservations WHERE guest_id = NEW.guest_id AND status = 'Checked-Out'),
            g.is_vip = CASE WHEN (SELECT COUNT(*) FROM reservations WHERE guest_id = NEW.guest_id AND status = 'Checked-Out') >= 3 THEN TRUE ELSE FALSE END
        WHERE g.id = NEW.guest_id;
    END IF;
END$$

DELIMITER ;

-- =====================================================
-- Create Indexes for Performance
-- =====================================================

-- Additional performance indexes
CREATE INDEX `idx_reservation_dates` ON `reservations` (`check_in_date`, `check_out_date`, `status`);
CREATE INDEX `idx_payment_reservation_status` ON `payments` (`reservation_id`, `status`);
CREATE INDEX `idx_room_status_type` ON `rooms` (`status`, `room_type_id`);

-- =====================================================
-- Grant Permissions (adjust as needed)
-- =====================================================
-- Example for creating a limited user for the application
-- CREATE USER 'hotel_app'@'localhost' IDENTIFIED BY 'strong_password_here';
-- GRANT SELECT, INSERT, UPDATE, DELETE ON hotel_management_system.* TO 'hotel_app'@'localhost';
-- FLUSH PRIVILEGES;

-- =====================================================
-- Database Information
-- =====================================================
SELECT 
    'Database created successfully!' as Status,
    'hotel_management_system' as Database_Name,
    COUNT(*) as Total_Tables 
FROM information_schema.tables 
WHERE table_schema = 'hotel_management_system';