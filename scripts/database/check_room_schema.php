<?php
// Check room-related table schemas
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "hotel_management_system";

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<h3>Room Schema Analysis</h3>";

// Check reservations table
echo "<h4>Reservations Table:</h4>";
$result = $conn->query("DESCRIBE reservations");
while ($row = $result->fetch_assoc()) {
    echo $row['Field'] . " - " . $row['Type'] . "<br>";
}

echo "<h4>Rooms Table:</h4>";
$result = $conn->query("DESCRIBE rooms");
while ($row = $result->fetch_assoc()) {
    echo $row['Field'] . " - " . $row['Type'] . "<br>";
}

$conn->close();
?>