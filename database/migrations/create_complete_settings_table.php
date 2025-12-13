<?php
/**
 * Create Complete Settings Table
 * This script creates the settings table with all necessary columns for full functionality
 */

// Database configuration
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "hotel_management_system";

// Create connection
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<h3>Creating Complete Settings Table...</h3>";

// Drop existing table if it exists
$drop_sql = "DROP TABLE IF EXISTS settings";
if ($conn->query($drop_sql)) {
    echo "✅ Existing settings table dropped<br>";
} else {
    echo "⚠️ No existing settings table to drop<br>";
}

// Create settings table with full schema
$create_table_sql = "
CREATE TABLE `settings` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `setting_key` VARCHAR(100) NOT NULL UNIQUE,
    `setting_value` TEXT NOT NULL,
    `setting_type` ENUM('text', 'textarea', 'number', 'email', 'url', 'time', 'date', 'boolean', 'select', 'file', 'color') DEFAULT 'text',
    `setting_category` VARCHAR(50) DEFAULT 'general',
    `setting_label` VARCHAR(200) DEFAULT NULL,
    `setting_description` TEXT DEFAULT NULL,
    `setting_options` JSON DEFAULT NULL,
    `is_required` BOOLEAN DEFAULT FALSE,
    `display_order` INT(11) DEFAULT 0,
    `is_editable` BOOLEAN DEFAULT TRUE,
    `is_visible` BOOLEAN DEFAULT TRUE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_category` (`setting_category`),
    INDEX `idx_key` (`setting_key`),
    INDEX `idx_order` (`display_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
";

if ($conn->query($create_table_sql) === TRUE) {
    echo "✅ Settings table created successfully!<br><br>";

    // Insert default hotel settings
    echo "<h4>Inserting default hotel settings...</h4>";
    
    $default_settings = [
        // Hotel Information
        ['hotel_name', 'Grand Hotel Philippines', 'text', 'hotel_info', 'Hotel Name', 'The official name of your hotel', NULL, 1, 1],
        ['hotel_address', '123 Ayala Avenue, Makati City, Philippines', 'textarea', 'hotel_info', 'Hotel Address', 'Complete physical address of the hotel', NULL, 1, 2],
        ['hotel_phone', '+63-2-123-4567', 'text', 'hotel_info', 'Hotel Phone Number', 'Main reception phone number', NULL, 1, 3],
        ['hotel_email', 'info@grandhotel.ph', 'email', 'hotel_info', 'Hotel Email', 'Main contact email for reservations and inquiries', NULL, 1, 4],
        ['hotel_website', 'https://grandhotel.ph', 'url', 'hotel_info', 'Hotel Website', 'Official hotel website URL', NULL, 0, 5],
        
        // Operations
        ['check_in_time', '15:00', 'time', 'operations', 'Standard Check-in Time', 'Default time when rooms are available for check-in', NULL, 1, 1],
        ['check_out_time', '11:00', 'time', 'operations', 'Standard Check-out Time', 'Default time when guests must check out', NULL, 1, 2],
        ['currency', 'PHP', 'select', 'operations', 'Hotel Currency', 'Primary currency used for all transactions', '["PHP", "USD", "EUR", "GBP", "JPY", "CAD", "AUD"]', 1, 3],
        ['tax_rate', '12.00', 'number', 'operations', 'Tax Rate (%)', 'Default tax rate applied to room charges', NULL, 1, 4],
        ['cancellation_hours', '24', 'number', 'operations', 'Free Cancellation (Hours)', 'Hours before check-in when guests can cancel for free', NULL, 1, 5],
        ['late_checkout_fee', '500.00', 'number', 'operations', 'Late Check-out Fee (PHP)', 'Fee charged for late check-out (per hour)', NULL, 0, 6],
        
        // Policies
        ['pet_policy', 'Pets allowed with additional fee', 'select', 'policies', 'Pet Policy', 'Hotel policy regarding pets', '["No pets allowed", "Pets allowed with additional fee", "Pets allowed free of charge", "Service animals only"]', 1, 1],
        ['smoking_policy', 'Non-smoking property', 'select', 'policies', 'Smoking Policy', 'Hotel smoking policy', '["Non-smoking property", "Designated smoking areas only", "Smoking allowed in some rooms", "Smoking allowed throughout"]', 1, 2],
        ['min_age_checkin', '18', 'number', 'policies', 'Minimum Age for Check-in', 'Minimum age required to check in without guardian', NULL, 1, 3],
        ['extra_person_fee', '300.00', 'number', 'policies', 'Extra Person Fee (PHP)', 'Fee for additional guests beyond room capacity', NULL, 0, 4],
        
        // Services
        ['wifi_available', '1', 'boolean', 'services', 'Free WiFi Available', 'Free WiFi available to guests', NULL, 1, 1],
        ['parking_available', '1', 'boolean', 'services', 'Parking Available', 'Parking facilities available for guests', NULL, 1, 2],
        ['parking_fee', '100.00', 'number', 'services', 'Parking Fee (PHP per night)', 'Daily parking fee (set to 0 for free parking)', NULL, 0, 3],
        ['breakfast_included', '1', 'boolean', 'services', 'Breakfast Included', 'Complimentary breakfast included in room rate', NULL, 1, 4],
        ['airport_shuttle', '1', 'boolean', 'services', 'Airport Shuttle Service', 'Airport shuttle service available', NULL, 1, 5],
        ['pool_available', '1', 'boolean', 'services', 'Swimming Pool', 'Swimming pool available for guests', NULL, 1, 6],
        ['spa_available', '0', 'boolean', 'services', 'Spa Services', 'Spa and wellness services available', NULL, 1, 7],
        
        // System Settings  
        ['timezone', 'Asia/Manila', 'select', 'system', 'System Timezone', 'Default timezone for the hotel management system', '["Asia/Manila", "Asia/Singapore", "Asia/Tokyo", "America/New_York", "Europe/London"]', 1, 1],
        ['date_format', 'Y-m-d', 'select', 'system', 'Date Format', 'Date format used throughout the system', '["Y-m-d", "m/d/Y", "d/m/Y", "d-m-Y"]', 1, 2],
        ['time_format', 'H:i', 'select', 'system', 'Time Format', 'Time format used throughout the system', '["H:i", "h:i A", "g:i A"]', 1, 3],
        ['records_per_page', '20', 'select', 'system', 'Records Per Page', 'Number of records to show per page in lists', '["10", "20", "50", "100"]', 1, 4],
        ['session_timeout', '3600', 'number', 'system', 'Session Timeout (seconds)', 'User session timeout in seconds', NULL, 1, 5],
        
        // Notification Settings
        ['email_notifications', '1', 'boolean', 'notifications', 'Email Notifications', 'Enable email notifications for bookings and system events', NULL, 1, 1],
        ['sms_notifications', '0', 'boolean', 'notifications', 'SMS Notifications', 'Enable SMS notifications for urgent updates', NULL, 1, 2],
        ['notification_email', 'admin@grandhotel.ph', 'email', 'notifications', 'Notification Email', 'Email address to receive system notifications', NULL, 1, 3]
    ];
    
    $insert_stmt = $conn->prepare("
        INSERT INTO settings 
        (setting_key, setting_value, setting_type, setting_category, setting_label, setting_description, setting_options, is_required, display_order) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $success_count = 0;
    foreach ($default_settings as $setting) {
        $insert_stmt->bind_param("ssssssiii", 
            $setting[0], $setting[1], $setting[2], $setting[3], 
            $setting[4], $setting[5], $setting[6], $setting[7], $setting[8]
        );
        
        if ($insert_stmt->execute()) {
            $success_count++;
        } else {
            echo "❌ Error inserting {$setting[0]}: " . $conn->error . "<br>";
        }
    }
    
    echo "✅ Inserted {$success_count} default settings<br><br>";
    $insert_stmt->close();
    
    echo "<h4>Settings Categories Created:</h4>";
    echo "📋 <strong>Hotel Information</strong> - Basic contact and hotel details<br>";
    echo "⏰ <strong>Operations</strong> - Check-in/out times, currency, and operational settings<br>";
    echo "📝 <strong>Policies</strong> - Pet policy, smoking rules, age restrictions<br>";
    echo "🛎️ <strong>Services</strong> - Available amenities and guest services<br>";
    echo "⚙️ <strong>System</strong> - System-wide configuration options<br>";
    echo "📧 <strong>Notifications</strong> - Email and SMS notification settings<br><br>";
    
    echo "<strong>✅ Complete settings system ready!</strong><br>";
    echo "<p>You can now access the full-featured settings management at:</p>";
    echo "<a href='admin/modules/settings/general/' style='color: #2563eb; text-decoration: none;'>→ General Settings Module</a>";
    
} else {
    echo "❌ Error creating settings table: " . $conn->error;
}

$conn->close();
?>