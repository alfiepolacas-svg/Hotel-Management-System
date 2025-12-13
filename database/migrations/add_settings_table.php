<?php
/**
 * Add Settings Table Migration
 * Creates settings table for comprehensive application configuration management
 */

// Database connection
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "hotel_management_system";

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<h2>Adding Settings Management System</h2>";

try {
    // Check if settings table already exists
    $check_settings = $conn->query("SHOW TABLES LIKE 'settings'");
    
    if ($check_settings->num_rows > 0) {
        echo "<p>✓ Settings table already exists</p>";
    } else {
        echo "<p>Creating settings table...</p>";
        
        $create_settings = "
            CREATE TABLE `settings` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `setting_key` varchar(255) NOT NULL UNIQUE,
                `setting_value` text DEFAULT NULL,
                `setting_type` enum('text', 'textarea', 'number', 'boolean', 'select', 'email', 'url', 'color', 'date', 'time', 'datetime', 'file') NOT NULL DEFAULT 'text',
                `setting_category` varchar(100) NOT NULL DEFAULT 'general',
                `setting_label` varchar(255) NOT NULL,
                `setting_description` text DEFAULT NULL,
                `setting_options` text DEFAULT NULL COMMENT 'JSON array for select options',
                `is_system` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'System settings cannot be deleted',
                `is_required` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Required settings must have a value',
                `validation_rules` text DEFAULT NULL COMMENT 'JSON validation rules',
                `display_order` int(11) NOT NULL DEFAULT 0,
                `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `idx_setting_key` (`setting_key`),
                KEY `idx_category` (`setting_category`),
                KEY `idx_display_order` (`display_order`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
        
        if ($conn->query($create_settings)) {
            echo "✓ Settings table created successfully<br>";
        } else {
            throw new Exception("Error creating settings table: " . $conn->error);
        }
    }
    
    // Insert default settings
    echo "<h3>Setting up default configuration...</h3>";
    
    $default_settings = [
        // Hotel Information
        [
            'key' => 'hotel_name',
            'value' => 'Grand Hotel',
            'type' => 'text',
            'category' => 'hotel_info',
            'label' => 'Hotel Name',
            'description' => 'The name of your hotel',
            'required' => 1,
            'system' => 1,
            'order' => 1
        ],
        [
            'key' => 'hotel_address',
            'value' => '123 Main Street, City, Country',
            'type' => 'textarea',
            'category' => 'hotel_info',
            'label' => 'Hotel Address',
            'description' => 'Complete address of the hotel',
            'required' => 1,
            'system' => 1,
            'order' => 2
        ],
        [
            'key' => 'hotel_phone',
            'value' => '+1-234-567-8900',
            'type' => 'text',
            'category' => 'hotel_info',
            'label' => 'Hotel Phone',
            'description' => 'Primary contact phone number',
            'required' => 1,
            'system' => 1,
            'order' => 3
        ],
        [
            'key' => 'hotel_email',
            'value' => 'info@grandhotel.com',
            'type' => 'email',
            'category' => 'hotel_info',
            'label' => 'Hotel Email',
            'description' => 'Primary contact email address',
            'required' => 1,
            'system' => 1,
            'order' => 4
        ],
        [
            'key' => 'hotel_website',
            'value' => 'https://grandhotel.com',
            'type' => 'url',
            'category' => 'hotel_info',
            'label' => 'Hotel Website',
            'description' => 'Hotel website URL',
            'required' => 0,
            'system' => 1,
            'order' => 5
        ],
        [
            'key' => 'hotel_logo',
            'value' => '',
            'type' => 'file',
            'category' => 'hotel_info',
            'label' => 'Hotel Logo',
            'description' => 'Upload hotel logo for invoices and documents',
            'required' => 0,
            'system' => 1,
            'order' => 6
        ],
        
        // Business Settings
        [
            'key' => 'currency_code',
            'value' => 'USD',
            'type' => 'select',
            'category' => 'business',
            'label' => 'Currency Code',
            'description' => 'Default currency for all financial transactions',
            'options' => '["USD", "EUR", "GBP", "CAD", "AUD", "PHP", "JPY"]',
            'required' => 1,
            'system' => 1,
            'order' => 10
        ],
        [
            'key' => 'currency_symbol',
            'value' => '$',
            'type' => 'text',
            'category' => 'business',
            'label' => 'Currency Symbol',
            'description' => 'Currency symbol to display',
            'required' => 1,
            'system' => 1,
            'order' => 11
        ],
        [
            'key' => 'tax_rate',
            'value' => '10.00',
            'type' => 'number',
            'category' => 'business',
            'label' => 'Default Tax Rate (%)',
            'description' => 'Default tax rate for invoices and billing',
            'required' => 1,
            'system' => 1,
            'order' => 12
        ],
        [
            'key' => 'check_in_time',
            'value' => '15:00',
            'type' => 'time',
            'category' => 'business',
            'label' => 'Check-in Time',
            'description' => 'Standard check-in time',
            'required' => 1,
            'system' => 1,
            'order' => 13
        ],
        [
            'key' => 'check_out_time',
            'value' => '11:00',
            'type' => 'time',
            'category' => 'business',
            'label' => 'Check-out Time',
            'description' => 'Standard check-out time',
            'required' => 1,
            'system' => 1,
            'order' => 14
        ],
        [
            'key' => 'cancellation_policy',
            'value' => 'Free cancellation up to 24 hours before check-in. Late cancellations subject to one night charge.',
            'type' => 'textarea',
            'category' => 'business',
            'label' => 'Cancellation Policy',
            'description' => 'Hotel cancellation policy text',
            'required' => 1,
            'system' => 1,
            'order' => 15
        ],
        
        // System Settings
        [
            'key' => 'timezone',
            'value' => 'America/New_York',
            'type' => 'select',
            'category' => 'system',
            'label' => 'Timezone',
            'description' => 'System timezone for dates and times',
            'options' => '["America/New_York", "America/Chicago", "America/Denver", "America/Los_Angeles", "Europe/London", "Europe/Paris", "Asia/Tokyo", "Asia/Manila", "Australia/Sydney"]',
            'required' => 1,
            'system' => 1,
            'order' => 20
        ],
        [
            'key' => 'date_format',
            'value' => 'Y-m-d',
            'type' => 'select',
            'category' => 'system',
            'label' => 'Date Format',
            'description' => 'Default date display format',
            'options' => '["Y-m-d", "m/d/Y", "d/m/Y", "F j, Y", "M d, Y"]',
            'required' => 1,
            'system' => 1,
            'order' => 21
        ],
        [
            'key' => 'time_format',
            'value' => 'H:i',
            'type' => 'select',
            'category' => 'system',
            'label' => 'Time Format',
            'description' => 'Default time display format',
            'options' => '["H:i", "h:i A", "H:i:s", "h:i:s A"]',
            'required' => 1,
            'system' => 1,
            'order' => 22
        ],
        [
            'key' => 'records_per_page',
            'value' => '20',
            'type' => 'select',
            'category' => 'system',
            'label' => 'Records Per Page',
            'description' => 'Number of records to show per page in listings',
            'options' => '["10", "20", "25", "50", "100"]',
            'required' => 1,
            'system' => 1,
            'order' => 23
        ],
        [
            'key' => 'backup_retention_days',
            'value' => '30',
            'type' => 'number',
            'category' => 'system',
            'label' => 'Backup Retention (Days)',
            'description' => 'Number of days to keep database backups',
            'required' => 1,
            'system' => 1,
            'order' => 24
        ],
        
        // Email Settings
        [
            'key' => 'email_enabled',
            'value' => '0',
            'type' => 'boolean',
            'category' => 'email',
            'label' => 'Enable Email Notifications',
            'description' => 'Enable automatic email notifications',
            'required' => 1,
            'system' => 1,
            'order' => 30
        ],
        [
            'key' => 'smtp_host',
            'value' => '',
            'type' => 'text',
            'category' => 'email',
            'label' => 'SMTP Host',
            'description' => 'SMTP server hostname',
            'required' => 0,
            'system' => 1,
            'order' => 31
        ],
        [
            'key' => 'smtp_port',
            'value' => '587',
            'type' => 'number',
            'category' => 'email',
            'label' => 'SMTP Port',
            'description' => 'SMTP server port (usually 587 for TLS)',
            'required' => 0,
            'system' => 1,
            'order' => 32
        ],
        [
            'key' => 'smtp_username',
            'value' => '',
            'type' => 'text',
            'category' => 'email',
            'label' => 'SMTP Username',
            'description' => 'SMTP authentication username',
            'required' => 0,
            'system' => 1,
            'order' => 33
        ],
        [
            'key' => 'smtp_password',
            'value' => '',
            'type' => 'text',
            'category' => 'email',
            'label' => 'SMTP Password',
            'description' => 'SMTP authentication password',
            'required' => 0,
            'system' => 1,
            'order' => 34
        ],
        [
            'key' => 'from_email',
            'value' => 'noreply@grandhotel.com',
            'type' => 'email',
            'category' => 'email',
            'label' => 'From Email Address',
            'description' => 'Default sender email address',
            'required' => 0,
            'system' => 1,
            'order' => 35
        ],
        [
            'key' => 'from_name',
            'value' => 'Grand Hotel',
            'type' => 'text',
            'category' => 'email',
            'label' => 'From Name',
            'description' => 'Default sender name',
            'required' => 0,
            'system' => 1,
            'order' => 36
        ],
        
        // Security Settings
        [
            'key' => 'session_timeout',
            'value' => '3600',
            'type' => 'select',
            'category' => 'security',
            'label' => 'Session Timeout (seconds)',
            'description' => 'User session timeout duration',
            'options' => '["1800", "3600", "7200", "14400", "28800"]',
            'required' => 1,
            'system' => 1,
            'order' => 40
        ],
        [
            'key' => 'password_min_length',
            'value' => '8',
            'type' => 'number',
            'category' => 'security',
            'label' => 'Minimum Password Length',
            'description' => 'Minimum number of characters for passwords',
            'required' => 1,
            'system' => 1,
            'order' => 41
        ],
        [
            'key' => 'require_strong_passwords',
            'value' => '1',
            'type' => 'boolean',
            'category' => 'security',
            'label' => 'Require Strong Passwords',
            'description' => 'Require passwords to contain uppercase, lowercase, numbers, and symbols',
            'required' => 1,
            'system' => 1,
            'order' => 42
        ],
        [
            'key' => 'login_attempts_limit',
            'value' => '5',
            'type' => 'number',
            'category' => 'security',
            'label' => 'Login Attempts Limit',
            'description' => 'Maximum failed login attempts before account lockout',
            'required' => 1,
            'system' => 1,
            'order' => 43
        ]
    ];
    
    $settings_created = 0;
    
    foreach ($default_settings as $setting) {
        // Check if setting already exists
        $check_stmt = $conn->prepare("SELECT id FROM settings WHERE setting_key = ?");
        $check_stmt->bind_param("s", $setting['key']);
        $check_stmt->execute();
        $exists = $check_stmt->get_result()->fetch_assoc();
        $check_stmt->close();
        
        if (!$exists) {
            $insert_stmt = $conn->prepare("
                INSERT INTO settings 
                (setting_key, setting_value, setting_type, setting_category, setting_label, 
                 setting_description, setting_options, is_system, is_required, display_order) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $insert_stmt->bind_param(
                "ssssssssii",
                $setting['key'], $setting['value'], $setting['type'], $setting['category'], $setting['label'],
                $setting['description'], $setting['options'], $setting['system'], $setting['required'], $setting['order']
            );
            
            if ($insert_stmt->execute()) {
                $settings_created++;
                echo "✓ Added setting: {$setting['label']}<br>";
            } else {
                echo "⚠ Warning: Could not add setting {$setting['key']}: " . $conn->error . "<br>";
            }
            
            $insert_stmt->close();
        } else {
            echo "✓ Setting already exists: {$setting['label']}<br>";
        }
    }
    
    // Create a settings cache file for faster access
    echo "<h3>Creating settings cache...</h3>";
    
    $cache_dir = dirname(__FILE__) . '/admin/cache/';
    if (!is_dir($cache_dir)) {
        mkdir($cache_dir, 0755, true);
    }
    
    // Get all settings for cache
    $all_settings = [];
    $result = $conn->query("SELECT setting_key, setting_value FROM settings");
    while ($row = $result->fetch_assoc()) {
        $all_settings[$row['setting_key']] = $row['setting_value'];
    }
    
    $cache_file = $cache_dir . 'settings.json';
    if (file_put_contents($cache_file, json_encode($all_settings, JSON_PRETTY_PRINT))) {
        echo "✓ Settings cache created at: {$cache_file}<br>";
    } else {
        echo "⚠ Warning: Could not create settings cache<br>";
    }
    
    echo "<h3>✅ Settings system setup complete!</h3>";
    echo "<p>Created {$settings_created} new settings.</p>";
    echo "<p>Features included:</p>";
    echo "<ul>";
    echo "<li>✓ Hotel Information (name, address, contact details)</li>";
    echo "<li>✓ Business Settings (currency, tax rates, check-in/out times)</li>";
    echo "<li>✓ System Configuration (timezone, date formats, pagination)</li>";
    echo "<li>✓ Email Configuration (SMTP settings for notifications)</li>";
    echo "<li>✓ Security Settings (session timeout, password policies)</li>";
    echo "<li>✓ Settings categorization and validation</li>";
    echo "<li>✓ System vs user-configurable settings</li>";
    echo "<li>✓ Settings caching for performance</li>";
    echo "</ul>";
    echo "<p><a href='admin/modules/settings/general/' style='background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to General Settings</a></p>";

} catch (Exception $e) {
    echo "<h3 style='color: red;'>❌ Error: " . $e->getMessage() . "</h3>";
}

$conn->close();
?>