<?php
// Check refund-related table schemas
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "hotel_management_system";

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<h3>Refund Schema Analysis</h3>";

// Check if refunds table exists
$tables_result = $conn->query("SHOW TABLES LIKE 'refunds'");
if ($tables_result->num_rows > 0) {
    echo "<h4>Refunds Table:</h4>";
    $result = $conn->query("DESCRIBE refunds");
    while ($row = $result->fetch_assoc()) {
        echo $row['Field'] . " - " . $row['Type'] . "<br>";
    }
} else {
    echo "<h4>❌ Refunds table does not exist</h4>";
}

echo "<h4>Payments Table (for refund tracking):</h4>";
$result = $conn->query("DESCRIBE payments");
while ($row = $result->fetch_assoc()) {
    echo $row['Field'] . " - " . $row['Type'] . "<br>";
}

echo "<h4>Invoices Table (for refund tracking):</h4>";
$tables_result = $conn->query("SHOW TABLES LIKE 'invoices'");
if ($tables_result->num_rows > 0) {
    $result = $conn->query("DESCRIBE invoices");
    while ($row = $result->fetch_assoc()) {
        echo $row['Field'] . " - " . $row['Type'] . "<br>";
    }
} else {
    echo "<h4>❌ Invoices table does not exist</h4>";
}

// Check payments with refund-related status
echo "<h4>Existing Payment Status Values:</h4>";
$result = $conn->query("SELECT DISTINCT status FROM payments ORDER BY status");
while ($row = $result->fetch_assoc()) {
    echo "- " . $row['status'] . "<br>";
}

$conn->close();
?>