<?php
// Check settings-related table schemas
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "hotel_management_system";

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<h3>Settings Schema Analysis</h3>";

// Check if settings table exists
$tables_result = $conn->query("SHOW TABLES LIKE 'settings'");
if ($tables_result->num_rows > 0) {
    echo "<h4>Settings Table:</h4>";
    $result = $conn->query("DESCRIBE settings");
    while ($row = $result->fetch_assoc()) {
        echo $row['Field'] . " - " . $row['Type'] . "<br>";
    }
    
    echo "<h4>Current Settings Values:</h4>";
    $result = $conn->query("SELECT * FROM settings ORDER BY setting_key");
    while ($row = $result->fetch_assoc()) {
        echo $row['setting_key'] . " = " . htmlspecialchars($row['setting_value']) . "<br>";
    }
} else {
    echo "<h4>❌ Settings table does not exist</h4>";
}

// Check if users table exists for user management
$tables_result = $conn->query("SHOW TABLES LIKE 'users'");
if ($tables_result->num_rows > 0) {
    echo "<h4>Users Table (for user management):</h4>";
    $result = $conn->query("DESCRIBE users");
    while ($row = $result->fetch_assoc()) {
        echo $row['Field'] . " - " . $row['Type'] . "<br>";
    }
} else {
    echo "<h4>❌ Users table does not exist</h4>";
}

$conn->close();
?>