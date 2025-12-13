<?php
// Check foreign key constraints for invoice tables
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "hotel_management_system";

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<h3>Foreign Key Constraint Analysis</h3>";

// Check reservations table structure
echo "<h4>Reservations Table Structure:</h4>";
$result = $conn->query("DESCRIBE reservations");
while ($row = $result->fetch_assoc()) {
    echo $row['Field'] . " - " . $row['Type'] . " - " . ($row['Key'] ?: 'No Key') . "<br>";
}

echo "<h4>Guests Table Structure:</h4>";
$result = $conn->query("DESCRIBE guests");
while ($row = $result->fetch_assoc()) {
    echo $row['Field'] . " - " . $row['Type'] . " - " . ($row['Key'] ?: 'No Key') . "<br>";
}

// Check existing foreign key constraints
echo "<h4>Existing Foreign Key Constraints:</h4>";
$result = $conn->query("
    SELECT 
        CONSTRAINT_NAME,
        TABLE_NAME,
        COLUMN_NAME,
        REFERENCED_TABLE_NAME,
        REFERENCED_COLUMN_NAME
    FROM information_schema.KEY_COLUMN_USAGE 
    WHERE CONSTRAINT_SCHEMA = 'hotel_management_system'
    AND REFERENCED_TABLE_NAME IS NOT NULL
");

while ($row = $result->fetch_assoc()) {
    echo "{$row['TABLE_NAME']}.{$row['COLUMN_NAME']} -> {$row['REFERENCED_TABLE_NAME']}.{$row['REFERENCED_COLUMN_NAME']}<br>";
}

// Check table engine
echo "<h4>Table Engines:</h4>";
$result = $conn->query("
    SELECT TABLE_NAME, ENGINE 
    FROM information_schema.TABLES 
    WHERE TABLE_SCHEMA = 'hotel_management_system'
    AND TABLE_NAME IN ('guests', 'reservations')
");

while ($row = $result->fetch_assoc()) {
    echo "{$row['TABLE_NAME']}: {$row['ENGINE']}<br>";
}

$conn->close();
?>