<?php
/**
 * Create Basic Settings Table
 * Creates a minimal settings table if the full migration hasn't been run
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

echo "<h2>Creating Basic Settings Table</h2>";

try {
    // Check if settings table exists
    $check_settings = $conn->query("SHOW TABLES LIKE 'settings'");
    
    if ($check_settings->num_rows > 0) {
        echo "<p>✓ Settings table already exists</p>";
        
        // Check current structure
        echo "<h3>Current Table Structure:</h3>";
        $columns_result = $conn->query("DESCRIBE settings");
        echo "<ul>";
        while ($col = $columns_result->fetch_assoc()) {
            echo "<li>{$col['Field']} - {$col['Type']}</li>";
        }
        echo "</ul>";
        
        // Check if we need to add missing columns
        $columns_check = $conn->query("SHOW COLUMNS FROM settings");
        $existing_columns = [];
        while ($col = $columns_check->fetch_assoc()) {
            $existing_columns[] = $col['Field'];
        }
        
        $required_columns = [
            'setting_category' => "VARCHAR(100) NOT NULL DEFAULT 'general'",
            'setting_type' => "ENUM('text', 'textarea', 'number', 'boolean', 'select', 'email', 'url') NOT NULL DEFAULT 'text'",
            'setting_label' => "VARCHAR(255) NOT NULL DEFAULT ''",
            'setting_description' => "TEXT DEFAULT NULL"
        ];
        
        $columns_added = 0;
        foreach ($required_columns as $column_name => $column_definition) {
            if (!in_array($column_name, $existing_columns)) {
                echo "<p>Adding missing column: {$column_name}...</p>";
                $add_column = "ALTER TABLE settings ADD COLUMN {$column_name} {$column_definition}";
                
                if ($conn->query($add_column)) {
                    echo "✓ Added column: {$column_name}<br>";
                    $columns_added++;
                } else {
                    echo "⚠ Warning: Could not add column {$column_name}: " . $conn->error . "<br>";
                }
            }
        }
        
        if ($columns_added > 0) {
            echo "<p> Added {$columns_added} missing columns to settings table.</p>";
        } else {
            echo "<p>✓ Settings table structure is complete.</p>";
        }
        
    } else {
        echo "<p>Creating basic settings table...</p>";
        
        $create_settings = "
            CREATE TABLE `settings` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `setting_key` varchar(255) NOT NULL UNIQUE,
                `setting_value` text DEFAULT NULL,
                `setting_type` enum('text', 'textarea', 'number', 'boolean', 'select', 'email', 'url') NOT NULL DEFAULT 'text',
                `setting_category` varchar(100) NOT NULL DEFAULT 'general',
                `setting_label` varchar(255) NOT NULL,
                `setting_description` text DEFAULT NULL,
                `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `idx_setting_key` (`setting_key`),
                KEY `idx_category` (`setting_category`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
        
        if ($conn->query($create_settings)) {
            echo "✓ Settings table created successfully<br>";
        } else {
            throw new Exception("Error creating settings table: " . $conn->error);
        }
    }
    
    // Insert basic settings if table is empty
    $count_check = $conn->query("SELECT COUNT(*) as count FROM settings");
    $setting_count = $count_check->fetch_assoc()['count'];
    
    if ($setting_count == 0) {
        echo "<h3>Adding basic settings...</h3>";
        
        $basic_settings = [
            ['hotel_name', 'Grand Hotel', 'text', 'hotel_info', 'Hotel Name', 'The name of your hotel'],
            ['hotel_email', 'info@hotel.com', 'email', 'hotel_info', 'Hotel Email', 'Primary contact email address'],
            ['hotel_phone', '+1-234-567-8900', 'text', 'hotel_info', 'Hotel Phone', 'Primary contact phone number'],
            ['hotel_address', '123 Main Street, City, Country', 'textarea', 'hotel_info', 'Hotel Address', 'Complete address of the hotel'],
            ['currency_code', 'USD', 'text', 'business', 'Currency Code', 'Default currency code'],
            ['currency_symbol', '$', 'text', 'business', 'Currency Symbol', 'Currency symbol to display'],
            ['tax_rate', '10.00', 'number', 'business', 'Tax Rate (%)', 'Default tax rate for invoices'],
            ['check_in_time', '15:00', 'text', 'business', 'Check-in Time', 'Standard check-in time'],
            ['check_out_time', '11:00', 'text', 'business', 'Check-out Time', 'Standard check-out time'],
            ['timezone', 'America/New_York', 'text', 'system', 'Timezone', 'System timezone'],
            ['date_format', 'Y-m-d', 'select', 'system', 'Date Format', 'Default date display format'],
            ['records_per_page', '20', 'select', 'system', 'Records Per Page', 'Number of records per page in listings']
        ];
        
        $settings_added = 0;
        $insert_stmt = $conn->prepare("INSERT INTO settings (setting_key, setting_value, setting_type, setting_category, setting_label, setting_description) VALUES (?, ?, ?, ?, ?, ?)");
        
        foreach ($basic_settings as $setting) {
            $insert_stmt->bind_param("ssssss", $setting[0], $setting[1], $setting[2], $setting[3], $setting[4], $setting[5]);
            if ($insert_stmt->execute()) {
                echo "✓ Added setting: {$setting[4]}<br>";
                $settings_added++;
            } else {
                echo "⚠ Warning: Could not add setting {$setting[0]}: " . $conn->error . "<br>";
            }
        }
        
        $insert_stmt->close();
        echo "<p>Added {$settings_added} basic settings.</p>";
        
    } else {
        echo "<p>✓ Settings table already contains {$setting_count} settings.</p>";
    }
    
    echo "<h3> Basic settings system ready!</h3>";
    echo "<p><a href='admin/modules/settings/general/' style='background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to General Settings</a></p>";

} catch (Exception $e) {
    echo "<h3 style='color: red;'> Error: " . $e->getMessage() . "</h3>";
}

$conn->close();
?>