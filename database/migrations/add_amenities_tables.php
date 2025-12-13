<?php
/**
 * Add Amenities Tables Migration
 * Creates the amenities and room_amenities tables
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

echo "<h2>Adding Amenities Tables to Hotel Management System</h2>";

try {
    // Check if amenities table exists
    $check_amenities = $conn->query("SHOW TABLES LIKE 'amenities'");
    
    if ($check_amenities->num_rows == 0) {
        echo "<p>Creating amenities table...</p>";
        
        $create_amenities = "
        CREATE TABLE `amenities` (
            `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
            `name` VARCHAR(100) NOT NULL UNIQUE,
            `description` TEXT,
            `icon` VARCHAR(50) DEFAULT NULL COMMENT 'Font Awesome icon class',
            `category` ENUM('Basic', 'Premium', 'Luxury', 'Technology', 'Bathroom', 'Kitchen', 'Entertainment', 'Business', 'Accessibility', 'Other') NOT NULL DEFAULT 'Basic',
            `is_active` BOOLEAN NOT NULL DEFAULT TRUE,
            `sort_order` INT(11) NOT NULL DEFAULT 0,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            INDEX `idx_category` (`category`),
            INDEX `idx_active` (`is_active`),
            INDEX `idx_sort` (`sort_order`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ";
        
        if ($conn->query($create_amenities)) {
            echo "✓ Amenities table created successfully<br>";
        } else {
            throw new Exception("Error creating amenities table: " . $conn->error);
        }
    } else {
        echo "✓ Amenities table already exists<br>";
    }

    // Check if room_amenities table exists
    $check_room_amenities = $conn->query("SHOW TABLES LIKE 'room_amenities'");
    
    if ($check_room_amenities->num_rows == 0) {
        echo "<p>Creating room_amenities table...</p>";
        
        $create_room_amenities = "
        CREATE TABLE `room_amenities` (
            `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
            `room_id` INT(11) UNSIGNED NOT NULL,
            `amenity_id` INT(11) UNSIGNED NOT NULL,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `unique_room_amenity` (`room_id`, `amenity_id`),
            FOREIGN KEY (`room_id`) REFERENCES `rooms`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
            FOREIGN KEY (`amenity_id`) REFERENCES `amenities`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
            INDEX `idx_room` (`room_id`),
            INDEX `idx_amenity` (`amenity_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ";
        
        if ($conn->query($create_room_amenities)) {
            echo "✓ Room amenities table created successfully<br>";
        } else {
            throw new Exception("Error creating room_amenities table: " . $conn->error);
        }
    } else {
        echo "✓ Room amenities table already exists<br>";
    }

    // Insert default amenities
    $amenities_count = $conn->query("SELECT COUNT(*) as count FROM amenities")->fetch_assoc()['count'];
    
    if ($amenities_count == 0) {
        echo "<p>Adding default amenities...</p>";
        
        $default_amenities = [
            // Basic amenities
            ['WiFi', 'Complimentary wireless internet access', 'fas fa-wifi', 'Basic', 1],
            ['Air Conditioning', 'Climate controlled room temperature', 'fas fa-wind', 'Basic', 2],
            ['Private Bathroom', 'En-suite bathroom with shower', 'fas fa-bath', 'Basic', 3],
            ['TV', 'Flat-screen television with cable channels', 'fas fa-tv', 'Basic', 4],
            ['Telephone', 'Direct dial telephone service', 'fas fa-phone', 'Basic', 5],
            
            // Premium amenities
            ['Mini Bar', 'Stocked mini refrigerator with beverages', 'fas fa-glass-martini-alt', 'Premium', 10],
            ['Room Service', '24-hour in-room dining service', 'fas fa-concierge-bell', 'Premium', 11],
            ['Safe', 'Electronic safe for valuables', 'fas fa-lock', 'Premium', 12],
            ['Balcony', 'Private balcony with outdoor seating', 'fas fa-door-open', 'Premium', 13],
            ['Work Desk', 'Dedicated workspace with ergonomic chair', 'fas fa-laptop', 'Premium', 14],
            
            // Luxury amenities
            ['Jacuzzi', 'Private hot tub for relaxation', 'fas fa-hot-tub', 'Luxury', 20],
            ['Kitchen', 'Fully equipped kitchenette', 'fas fa-utensils', 'Luxury', 21],
            ['Terrace', 'Private terrace with premium furniture', 'fas fa-tree', 'Luxury', 22],
            ['Sea View', 'Panoramic ocean view from room', 'fas fa-water', 'Luxury', 23],
            ['City View', 'Scenic city skyline view', 'fas fa-city', 'Luxury', 24],
            
            // Technology amenities
            ['Smart TV', 'Internet-enabled smart television', 'fas fa-desktop', 'Technology', 30],
            ['Bluetooth Speaker', 'Wireless audio system', 'fas fa-volume-up', 'Technology', 31],
            ['USB Ports', 'Multiple USB charging stations', 'fas fa-usb', 'Technology', 32],
            ['High-Speed Internet', 'Premium broadband internet access', 'fas fa-globe', 'Technology', 33],
            
            // Bathroom amenities
            ['Hair Dryer', 'Professional grade hair dryer', 'fas fa-wind', 'Bathroom', 40],
            ['Bathrobe', 'Plush terry cloth bathrobe', 'fas fa-user-tie', 'Bathroom', 41],
            ['Slippers', 'Comfortable room slippers', 'fas fa-shoe-prints', 'Bathroom', 42],
            ['Premium Toiletries', 'Luxury bath and body products', 'fas fa-pump-soap', 'Bathroom', 43],
            ['Towel Warmer', 'Heated towel rack', 'fas fa-fire', 'Bathroom', 44],
            
            // Kitchen amenities
            ['Coffee Maker', 'In-room coffee and tea station', 'fas fa-coffee', 'Kitchen', 50],
            ['Microwave', 'Compact microwave oven', 'fas fa-microwave', 'Kitchen', 51],
            ['Refrigerator', 'Full-size refrigerator', 'fas fa-temperature-low', 'Kitchen', 52],
            ['Dishwasher', 'Compact dishwasher', 'fas fa-sink', 'Kitchen', 53],
            
            // Entertainment amenities
            ['Gaming Console', 'Video game entertainment system', 'fas fa-gamepad', 'Entertainment', 60],
            ['Sound System', 'Premium audio entertainment center', 'fas fa-music', 'Entertainment', 61],
            ['Board Games', 'Collection of family board games', 'fas fa-chess', 'Entertainment', 62],
            
            // Business amenities
            ['Printer', 'Wireless printer and scanner', 'fas fa-print', 'Business', 70],
            ['Conference Call Setup', 'Professional video conferencing equipment', 'fas fa-video', 'Business', 71],
            ['Fax Machine', 'Business fax service', 'fas fa-fax', 'Business', 72],
            
            // Accessibility
            ['Wheelchair Accessible', 'ADA compliant room design', 'fas fa-wheelchair', 'Accessibility', 80],
            ['Hearing Accessible', 'Visual and vibrating alerts', 'fas fa-ear-deaf', 'Accessibility', 81],
            ['Grab Bars', 'Safety grab bars in bathroom', 'fas fa-hand-paper', 'Accessibility', 82],
            
            // Other amenities
            ['Pet Friendly', 'Pets welcome with special amenities', 'fas fa-paw', 'Other', 90],
            ['Smoking Allowed', 'Designated smoking area', 'fas fa-smoking', 'Other', 91],
            ['Extra Bed Available', 'Additional bed can be provided', 'fas fa-bed', 'Other', 92],
        ];
        
        $stmt = $conn->prepare("INSERT INTO amenities (name, description, icon, category, sort_order) VALUES (?, ?, ?, ?, ?)");
        
        foreach ($default_amenities as $amenity) {
            $stmt->bind_param("ssssi", $amenity[0], $amenity[1], $amenity[2], $amenity[3], $amenity[4]);
            $stmt->execute();
            echo "  ✓ Added: {$amenity[0]} ({$amenity[3]})<br>";
        }
        
        $stmt->close();
        echo "<p>✓ Added " . count($default_amenities) . " default amenities</p>";
    } else {
        echo "<p>✓ Default amenities already exist ($amenities_count amenities)</p>";
    }

    echo "<h3> Amenities tables setup complete!</h3>";
    echo "<p><a href='admin/modules/amenities/' style='background: #3498db; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Amenities Management</a></p>";

} catch (Exception $e) {
    echo "<h3 style='color: red;'> Error: " . $e->getMessage() . "</h3>";
}

$conn->close();
?>