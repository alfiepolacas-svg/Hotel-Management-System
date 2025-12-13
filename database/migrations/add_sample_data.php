<?php
/**
 * Add Sample Data for Hotel Management System
 * Run this once to populate the database with sample data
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

echo "<h2>Adding Sample Data to Hotel Management System</h2>";

// Check if room types exist
$room_types_count = $conn->query("SELECT COUNT(*) as count FROM room_types")->fetch_assoc()['count'];

if ($room_types_count == 0) {
    echo "<p>Adding sample room types...</p>";
    
    $room_types = [
        ['Standard Room', 2500.00, 'Comfortable room with basic amenities', 2],
        ['Deluxe Room', 3500.00, 'Spacious room with premium features', 2],
        ['Suite', 5000.00, 'Luxury suite with living area', 4],
        ['Family Room', 4500.00, 'Large room perfect for families', 4],
        ['Executive Room', 4000.00, 'Business-class room with work area', 2],
        ['Presidential Suite', 8000.00, 'Ultimate luxury accommodation', 6]
    ];
    
    $stmt = $conn->prepare("INSERT INTO room_types (type_name, base_price, description, max_occupancy) VALUES (?, ?, ?, ?)");
    
    foreach ($room_types as $type) {
        $stmt->bind_param("sdsi", $type[0], $type[1], $type[2], $type[3]);
        $stmt->execute();
        echo "  ✓ Added: {$type[0]}<br>";
    }
    $stmt->close();
} else {
    echo "<p>✓ Room types already exist ($room_types_count types)</p>";
}

// Check if rooms exist
$rooms_count = $conn->query("SELECT COUNT(*) as count FROM rooms")->fetch_assoc()['count'];

if ($rooms_count == 0) {
    echo "<p>Adding sample rooms...</p>";
    
    // Get room type IDs
    $room_types_result = $conn->query("SELECT id, type_name FROM room_types ORDER BY id");
    $room_types_data = $room_types_result->fetch_all(MYSQLI_ASSOC);
    
    $floors = [1, 2, 3, 4, 5];
    $statuses = ['Available', 'Available', 'Available', 'Available', 'Occupied', 'Maintenance'];
    
    $room_counter = 101;
    $total_rooms = 50;
    
    $stmt = $conn->prepare("INSERT INTO rooms (room_number, room_type_id, floor, capacity, price_per_night, status, description, amenities) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    
    for ($i = 0; $i < $total_rooms; $i++) {
        $room_type = $room_types_data[array_rand($room_types_data)];
        $floor = $floors[array_rand($floors)];
        $status = $statuses[array_rand($statuses)];
        
        $room_number = $floor . str_pad($room_counter % 100, 2, '0', STR_PAD_LEFT);
        $capacity = $room_type['type_name'] === 'Suite' || $room_type['type_name'] === 'Family Room' ? 4 : 2;
        $price = rand(2000, 8000);
        
        $description = "Beautiful {$room_type['type_name']} on floor {$floor}";
        $amenities = json_encode(['WiFi', 'Air Conditioning', 'TV', 'Minibar']);
        
        $stmt->bind_param("siiiisss", $room_number, $room_type['id'], $floor, $capacity, $price, $status, $description, $amenities);
        $stmt->execute();
        
        if ($i % 10 == 0) {
            echo "  ✓ Added {$room_number} - {$room_type['type_name']} ({$status})<br>";
        }
        
        $room_counter++;
    }
    
    $stmt->close();
    echo "<p>✓ Added {$total_rooms} sample rooms</p>";
} else {
    echo "<p>✓ Rooms already exist ($rooms_count rooms)</p>";
}

// Check if users exist
$users_count = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];

if ($users_count == 0) {
    echo "<p>Adding default admin user...</p>";
    
    $password = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users (username, email, password, first_name, last_name, phone, role) VALUES (?, ?, ?, ?, ?, ?, ?)");
    
    $username = 'admin';
    $email = 'admin@hotel.com';
    $first_name = 'Admin';
    $last_name = 'User';
    $phone = '+63 912 345 6789';
    $role = 'admin';
    
    $stmt->bind_param("sssssss", $username, $email, $password, $first_name, $last_name, $phone, $role);
    $stmt->execute();
    $stmt->close();
    
    echo "✓ Admin user created<br>";
    echo "<strong>Login credentials:</strong><br>";
    echo "Email: admin@hotel.com<br>";
    echo "Password: admin123<br>";
} else {
    echo "<p>✓ Users already exist ($users_count users)</p>";
}

$conn->close();

echo "<h3>Sample data setup complete!</h3>";
echo "<p><a href='admin/auth/login.php' style='background: #3498db; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Admin Panel</a></p>";
?>