<?php
/**
 * Database Check and Quick Fix Script
 * Run this to verify your database setup
 */

// Database connection
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "hotel_management_system";

// Try to connect
$conn = new mysqli($db_host, $db_user, $db_pass);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<h2>Database Setup Check</h2>";

// Check if database exists
$result = $conn->query("SHOW DATABASES LIKE '$db_name'");
if ($result->num_rows == 0) {
    echo "<p style='color: red;'> Database '$db_name' does not exist!</p>";
    echo "<p>Please run the following command in phpMyAdmin or MySQL:</p>";
    echo "<pre style='background: #f0f0f0; padding: 10px;'>mysql -u root -p < hotel_management_system.sql</pre>";
    echo "<p>Or import the hotel_management_system.sql file through phpMyAdmin.</p>";
    exit;
} else {
    echo "<p style='color: green;'> Database '$db_name' exists</p>";
}

// Select the database
$conn->select_db($db_name);

// Check for required tables
$required_tables = [
    'users' => 'User authentication and profiles',
    'rooms' => 'Hotel room inventory',
    'room_types' => 'Room categories',
    'guests' => 'Guest information',
    'reservations' => 'Booking records',
    'payments' => 'Payment transactions'
];

echo "<h3>Table Status:</h3>";
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Table Name</th><th>Status</th><th>Description</th></tr>";

$missing_tables = [];

foreach ($required_tables as $table => $description) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    if ($result->num_rows > 0) {
        // Check row count
        $count_result = $conn->query("SELECT COUNT(*) as count FROM $table");
        $count = $count_result->fetch_assoc()['count'];
        echo "<tr><td>$table</td><td style='color: green;'> Exists ($count rows)</td><td>$description</td></tr>";
    } else {
        echo "<tr><td>$table</td><td style='color: red;'> Missing</td><td>$description</td></tr>";
        $missing_tables[] = $table;
    }
}

echo "</table>";

if (!empty($missing_tables)) {
    echo "<h3 style='color: red;'>Action Required:</h3>";
    echo "<p>The following tables are missing: " . implode(', ', $missing_tables) . "</p>";
    echo "<p><strong>Solution:</strong></p>";
    echo "<ol>";
    echo "<li>Open phpMyAdmin</li>";
    echo "<li>Select the '$db_name' database (or create it if it doesn't exist)</li>";
    echo "<li>Go to the SQL tab</li>";
    echo "<li>Import or paste the contents of <code>hotel_management_system.sql</code></li>";
    echo "<li>Click 'Go' to execute</li>";
    echo "</ol>";
    
    echo "<h4>Alternative: Quick Command</h4>";
    echo "<pre style='background: #f0f0f0; padding: 10px;'>";
    echo "cd C:\\xampp\\htdocs\\3rd requirements\n";
    echo "mysql -u root -p hotel_management_system < hotel_management_system.sql";
    echo "</pre>";
} else {
    echo "<h3 style='color: green;'> All tables exist!</h3>";
    
    // Check if there's at least one admin user
    $admin_check = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin'");
    $admin_count = $admin_check->fetch_assoc()['count'];
    
    if ($admin_count == 0) {
        echo "<p style='color: orange;'> No admin user found. Creating default admin...</p>";
        
        // Create default admin
        $password = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (username, email, password, first_name, last_name, phone, role) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $username = 'admin';
        $email = 'admin@hotel.com';
        $first_name = 'Admin';
        $last_name = 'User';
        $phone = '+63 912 345 6789';
        $role = 'admin';
        
        $stmt->bind_param("sssssss", $username, $email, $password, $first_name, $last_name, $phone, $role);
        
        if ($stmt->execute()) {
            echo "<p style='color: green;'> Default admin user created!</p>";
            echo "<p><strong>Login credentials:</strong><br>";
            echo "Email: admin@hotel.com<br>";
            echo "Password: admin123</p>";
        } else {
            echo "<p style='color: red;'>Failed to create admin user: " . $stmt->error . "</p>";
        }
    } else {
        echo "<p style='color: green;'>Admin user exists</p>";
    }
    
    echo "<h3>Next Steps:</h3>";
    echo "<p><a href='admin/auth/login.php' style='background: #3498db; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Login Page</a></p>";
}

$conn->close();
?>