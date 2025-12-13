<?php
// Check current settings table structure
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "hotel_management_system";

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<h3>Current Settings Table Structure</h3>";

// Check if settings table exists
$tables_result = $conn->query("SHOW TABLES LIKE 'settings'");
if ($tables_result->num_rows > 0) {
    echo "<h4>Settings Table Columns:</h4>";
    $result = $conn->query("DESCRIBE settings");
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['Field'] . "</td>";
        echo "<td>" . $row['Type'] . "</td>";
        echo "<td>" . $row['Null'] . "</td>";
        echo "<td>" . $row['Key'] . "</td>";
        echo "<td>" . $row['Default'] . "</td>";
        echo "<td>" . $row['Extra'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h4>Current Data:</h4>";
    $data_result = $conn->query("SELECT * FROM settings LIMIT 5");
    if ($data_result->num_rows > 0) {
        echo "<table border='1' style='border-collapse: collapse;'>";
        $first_row = true;
        while ($row = $data_result->fetch_assoc()) {
            if ($first_row) {
                echo "<tr>";
                foreach (array_keys($row) as $column) {
                    echo "<th>" . htmlspecialchars($column) . "</th>";
                }
                echo "</tr>";
                $first_row = false;
            }
            echo "<tr>";
            foreach ($row as $value) {
                echo "<td>" . htmlspecialchars($value) . "</td>";
            }
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "No data in settings table.";
    }
} else {
    echo "<h4>Settings table does not exist</h4>";
    echo "<p>Please run the settings migration script first.</p>";
}

$conn->close();
?>